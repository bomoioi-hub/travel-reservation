<?php

namespace App\Http\Controllers\Manage;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Bagian yang sama untuk pengelolaan penerbangan, hotel, dan tur.
 */
class ProductController extends Controller
{
    public function __construct(protected AuditLogger $audit) {}

    /**
     * Arahkan ke jenis produk pertama yang boleh dikelola user.
     */
    public function index(Request $request): RedirectResponse
    {
        foreach (['flights', 'hotels', 'tours'] as $product) {
            if ($request->user()->can("{$product}.manage")) {
                return redirect()->route("manage.{$product}.index");
            }
        }

        abort(403);
    }

    /**
     * Pilihan operator hanya diberikan kepada Owner.
     *
     * @return Collection<int, User>
     */
    protected function operators(Request $request, RoleName $role): Collection
    {
        if ($request->user()->roleName() !== RoleName::Owner) {
            return new Collection;
        }

        return User::whereRelation('role', 'name', '=', $role->value)->where('is_active', true)->orderBy('name')->get();
    }

    /**
     * Operator selalu menjadi pemilik produknya sendiri, apa pun yang dikirim formulir.
     */
    protected function operatorId(Request $request, RoleName $role, ?int $currentOperatorId): int
    {
        if ($request->user()->roleName() !== RoleName::Owner) {
            return $request->user()->id;
        }

        $allowed = $this->operators($request, $role)->modelKeys();

        if ($currentOperatorId) {
            $allowed[] = $currentOperatorId;
        }

        return (int) $request->validate(['operator_id' => ['required', Rule::in($allowed)]])['operator_id'];
    }

    /**
     * Simpan produk dan catat kolom yang berubah.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function persist(Model $product, array $attributes, string $label): void
    {
        $isNew = ! $product->exists;
        $before = $product->getRawOriginal();
        $product->fill($attributes);

        $changes = $isNew ? [] : collect($product->getDirty())
            ->map(fn (mixed $value, string $field): array => ['from' => $before[$field] ?? null, 'to' => $value])
            ->all();

        if (! $isNew && $changes === []) {
            return;
        }

        $product->save();
        $this->audit->record($isNew ? 'product.created' : 'product.updated', ($isNew ? 'Menambah ' : 'Mengubah ').$label, $product, $changes);
    }

    protected function manageable(Builder $query, Request $request, int|string $id): Model
    {
        return $query->managedBy($request->user())->findOrFail($id);
    }
}
