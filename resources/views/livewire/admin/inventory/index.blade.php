<?php

use App\Models\InventoryItem;
use App\Services\InventoryService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] #[Title('Inventory - Olaer Spring Resort')] class extends Component
{
    use WithPagination;

    public string $search = '';
    public bool $lowOnly = false;
    public string $name = '', $category = '', $unit = 'pcs', $reorder = '0';
    public ?int $moveItem = null;
    public string $moveType = 'in', $moveQuantity = '', $note = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'lowOnly'])) {
            $this->resetPage();
        }
    }

    public function with(): array
    {
        return ['items' => InventoryItem::query()
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->when($this->lowOnly, fn ($q) => $q->whereColumn('quantity', '<=', 'reorder_level'))
            ->orderBy('name')->paginate(10)];
    }

    public function addItem(): void
    {
        $data = $this->validate([
            'name' => 'required|max:100|unique:tbl_inventory_item,name',
            'category' => 'required|max:60',
            'unit' => 'required|max:20',
            'reorder' => 'required|decimal:0,2|min:0|max:999999',
        ]);
        InventoryItem::create(['name' => $data['name'], 'category' => $data['category'], 'unit' => $data['unit'], 'reorder_level' => $data['reorder']]);
        $this->reset('name', 'category', 'reorder');
    }

    public function record(InventoryService $inventory): void
    {
        $this->validate([
            'moveItem' => 'required|exists:tbl_inventory_item,id',
            'moveType' => 'required|in:in,out,count',
            'moveQuantity' => 'required|decimal:0,2|min:0|max:999999',
            'note' => 'nullable|max:255',
        ]);
        $inventory->move($this->moveItem, $this->moveType, $this->moveQuantity, $this->note ?: null, auth()->id());
        $this->reset('moveItem', 'moveQuantity', 'note');
    }
}; ?>

<div class="space-y-6">
    <x-staff-page-header eyebrow="Administration" title="Inventory" description="Track supplies, stock movements and low stock." />

    <flux:card>
        <form wire:submit="addItem" class="grid items-end gap-3 sm:grid-cols-5">
            <flux:input wire:model="name" label="New item" />
            <flux:input wire:model="category" label="Category" />
            <flux:input wire:model="unit" label="Unit" />
            <flux:input wire:model="reorder" label="Reorder at" type="number" step="0.01" min="0" />
            <flux:button type="submit" variant="primary">Add item</flux:button>
        </form>
    </flux:card>

    <flux:card>
        <form wire:submit="record" class="grid items-end gap-3 sm:grid-cols-5">
            <flux:select wire:model="moveItem" label="Item">
                <option value="">Choose item</option>
                @foreach (\App\Models\InventoryItem::orderBy('name')->get() as $option)
                    <option value="{{ $option->id }}">{{ $option->name }}</option>
                @endforeach
            </flux:select>
            <flux:select wire:model="moveType" label="Movement">
                <option value="in">Stock in</option>
                <option value="out">Stock out</option>
                <option value="count">Physical count</option>
            </flux:select>
            <flux:input wire:model="moveQuantity" label="Quantity" type="number" step="0.01" min="0" />
            <flux:input wire:model="note" label="Note" />
            <flux:button type="submit" variant="primary">Record</flux:button>
        </form>
    </flux:card>

    <div class="flex gap-4">
        <flux:input wire:model.live.debounce.300ms="search" placeholder="Search items" />
        <flux:checkbox wire:model.live="lowOnly" label="Low stock only" />
    </div>

    <flux:card class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead><tr><th class="p-2">Item</th><th class="p-2">Category</th><th class="p-2">On hand</th><th class="p-2">Reorder at</th></tr></thead>
            <tbody>
                @forelse ($items as $item)
                    <tr wire:key="item-{{ $item->id }}" class="border-t">
                        <td class="p-2">{{ $item->name }}</td>
                        <td class="p-2">{{ $item->category }}</td>
                        <td @class(['p-2', 'font-semibold text-red-500' => $item->quantity <= $item->reorder_level])>{{ $item->quantity }} {{ $item->unit }}</td>
                        <td class="p-2">{{ $item->reorder_level }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-4 text-center">No items found.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $items->links() }}
    </flux:card>
</div>
