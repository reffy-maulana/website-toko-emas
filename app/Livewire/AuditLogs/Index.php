<?php

namespace App\Livewire\AuditLogs;

use App\Enums\Ability;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use UnitEnum;

#[Title('Riwayat audit')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        Gate::authorize(Ability::ViewAuditLogs->value);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /** @return list<string> */
    private function changedFields(AuditLog $entry): array
    {
        $oldValues = $this->auditValues($entry->old_values);
        $newValues = $this->auditValues($entry->new_values);
        $keys = array_unique(array_merge(array_keys($oldValues), array_keys($newValues)));

        return array_values(array_filter(
            array_map(static fn (int|string $key): string => (string) $key, $keys),
            fn (string $key): bool => ! $this->isSensitiveField($key),
        ));
    }

    private function actionLabel(string $action): string
    {
        return match ($action) {
            'inventory.created' => 'Barang dibuat',
            'inventory.updated' => 'Data barang diubah',
            'inventory.status_changed' => 'Status barang diubah',
            'sale.completed' => 'Penjualan selesai',
            'sale.cancelled' => 'Penjualan dibatalkan',
            'store-settings.updated' => 'Pengaturan toko diubah',
            'database.backup_downloaded' => 'Backup database diunduh',
            'user.created' => 'Akun pengguna dibuat',
            'user.updated' => 'Data pengguna diubah',
            default => 'Aktivitas tercatat',
        };
    }

    private function entityLabel(string $entityType): string
    {
        return match (class_basename($entityType)) {
            'InventoryItem' => 'Barang',
            'Sale' => 'Transaksi',
            'StoreSetting' => 'Pengaturan toko',
            'User' => 'Pengguna',
            default => 'Data',
        };
    }

    private function fieldLabel(string $field): string
    {
        return match ($field) {
            'name' => 'Nama',
            'email' => 'Email',
            'role' => 'Peran',
            'sku' => 'SKU',
            'status' => 'Status',
            'weight_grams' => 'Berat (gram)',
            'pricing_type' => 'Metode harga',
            'fixed_selling_price' => 'Harga jual tetap',
            'total_selling_price_override' => 'Harga jual total',
            'making_fee' => 'Ongkos',
            'received_at' => 'Tanggal masuk',
            'notes' => 'Catatan',
            'store_name' => 'Nama toko',
            'address' => 'Alamat',
            'phone' => 'Telepon',
            'receipt_footer' => 'Footer nota',
            'default_receipt_size' => 'Ukuran nota',
            'default_label_layout' => 'Tata letak label',
            'label_width_mm' => 'Lebar label (mm)',
            'label_height_mm' => 'Tinggi label (mm)',
            default => Str::headline($field),
        };
    }

    private function formatValue(mixed $value): string
    {
        if ($value === null) {
            return 'Kosong';
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if ($value instanceof UnitEnum) {
            return $value instanceof \BackedEnum ? (string) $value->value : $value->name;
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return is_string($encoded) ? $encoded : 'Tidak dapat ditampilkan';
    }

    public function render(): View
    {
        Gate::authorize(Ability::ViewAuditLogs->value);
        $search = mb_substr(trim($this->search), 0, 120);
        $entries = AuditLog::query()
            ->with('user:id,name')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('action', 'like', "%{$search}%")
                        ->orWhere('entity_type', 'like', "%{$search}%")
                        ->orWhereHas('user', function (Builder $userQuery) use ($search): void {
                            $userQuery->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25);

        return view('livewire.audit-logs.index', [
            'entries' => $entries,
            'displayEntries' => $entries->getCollection()->map(fn (AuditLog $entry): array => $this->presentEntry($entry)),
        ]);
    }

    /** @return array{id: int, time: string, actor: string, action: string, entity: string, entity_id: int|string, changes: list<array{field: string, old: string, new: string}>} */
    private function presentEntry(AuditLog $entry): array
    {
        $oldValues = $this->auditValues($entry->old_values);
        $newValues = $this->auditValues($entry->new_values);
        $changes = [];

        foreach ($this->changedFields($entry) as $field) {
            $changes[] = [
                'field' => $this->fieldLabel($field),
                'old' => array_key_exists($field, $oldValues) ? $this->formatValue($oldValues[$field]) : '—',
                'new' => array_key_exists($field, $newValues) ? $this->formatValue($newValues[$field]) : '—',
            ];
        }

        return [
            'id' => $entry->id,
            'time' => $entry->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            'actor' => $entry->user->name,
            'action' => $this->actionLabel($entry->action),
            'entity' => $this->entityLabel($entry->entity_type),
            'entity_id' => $entry->entity_id,
            'changes' => $changes,
        ];
    }

    private function isSensitiveField(string $field): bool
    {
        $normalized = Str::lower($field);

        return str_contains($normalized, 'password')
            || str_contains($normalized, 'secret')
            || str_contains($normalized, 'token')
            || str_ends_with($normalized, '_key');
    }

    /**
     * @param  array<array-key, mixed>|string|null  $values
     * @return array<array-key, mixed>
     */
    private function auditValues(array|string|null $values): array
    {
        if (is_array($values)) {
            return $values;
        }

        if (! is_string($values)) {
            return [];
        }

        $decoded = json_decode($values, true);

        return is_array($decoded) ? $decoded : [];
    }
}
