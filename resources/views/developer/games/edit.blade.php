<x-portal-layout title="Edit game" section="developer">
    <h1 class="screen-title">Edit — {{ $game->name }}</h1>
    <p class="mt-1 text-subtle">Changing the title, description, genre, or files sends the game back for review. Price changes apply instantly.</p>

    <form method="POST" action="{{ route('dev.games.update', $game) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('developer.games._form')
        <div class="mt-4 flex gap-3">
            <button class="btn-primary">Save changes</button>
            <a href="{{ route('dev.games.index') }}" class="btn-ghost">Cancel</a>
        </div>
    </form>

    <section id="iaps" class="mt-10 max-w-2xl">
        <h2 class="section-heading">In-app purchases</h2>
        <p class="mt-1 text-subtle">Add items or edit prices and availability without sending the game back for review.</p>

        @php $isCreateIap = old('_iap_form') === 'create'; @endphp
        <form method="POST" action="{{ route('dev.iaps.store', $game) }}" class="card mt-4 space-y-4 p-6">
            @csrf
            <input type="hidden" name="_iap_form" value="create">
            <h3 class="text-base font-semibold text-white">Add In-App Purchase</h3>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="iap-new-name" class="mb-1 block text-sm font-medium">Name</label>
                    <input type="text" id="iap-new-name" name="name" value="{{ $isCreateIap ? old('name') : '' }}" required maxlength="150" placeholder="e.g. 1000 Coins" class="input">
                    @if ($isCreateIap)
                        @error('name')<p class="field-error">{{ $message }}</p>@enderror
                    @endif
                </div>
                <div>
                    <label for="iap-new-price" class="mb-1 block text-sm font-medium">Price (IDR)</label>
                    <input type="number" id="iap-new-price" name="price" value="{{ $isCreateIap ? old('price') : '' }}" required min="0" step="0.01" placeholder="15000" class="input">
                    @if ($isCreateIap)
                        @error('price')<p class="field-error">{{ $message }}</p>@enderror
                    @endif
                </div>
            </div>

            <div>
                <label for="iap-new-type" class="mb-1 block text-sm font-medium">Type</label>
                <select id="iap-new-type" name="type" required class="input">
                    @foreach (['currency', 'item', 'upgrade', 'cosmetic'] as $type)
                        <option value="{{ $type }}" @selected(($isCreateIap ? old('type') : 'item') === $type)>{{ ucfirst($type) }}</option>
                    @endforeach
                </select>
                @if ($isCreateIap)
                    @error('type')<p class="field-error">{{ $message }}</p>@enderror
                @endif
            </div>

            <div>
                <label for="iap-new-description" class="mb-1 block text-sm font-medium">Description <span class="text-faint">(optional)</span></label>
                <textarea id="iap-new-description" name="description" rows="2" maxlength="1000" placeholder="Describe what the player unlocks…" class="input">{{ $isCreateIap ? old('description') : '' }}</textarea>
                @if ($isCreateIap)
                    @error('description')<p class="field-error">{{ $message }}</p>@enderror
                @endif
            </div>

            <div class="flex items-center gap-3">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" id="iap-new-active" name="is_active" value="1" @checked($isCreateIap ? (bool) old('is_active') : true) class="h-4 w-4 rounded border-border-strong bg-elevated accent-[#1D4ED8]">
                <label for="iap-new-active" class="text-[16.2px] text-subtle">Active in store</label>
            </div>

            <div>
                <button type="submit" class="btn-primary">Add IAP</button>
            </div>
        </form>

        @forelse ($game->iaps as $iap)
            @php $isThisIap = old('_iap_form') === 'edit-'.$iap->id; @endphp
            <form method="POST" action="{{ route('dev.iaps.update', $iap) }}" class="card mt-4 space-y-4 p-6">
                @csrf
                @method('PUT')
                <input type="hidden" name="_iap_form" value="edit-{{ $iap->id }}">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="iap-name-{{ $iap->id }}" class="mb-1 block text-sm font-medium">Name</label>
                        <input type="text" id="iap-name-{{ $iap->id }}" name="name" value="{{ $isThisIap ? old('name') : $iap->name }}" required maxlength="150" class="input">
                        @if ($isThisIap)
                            @error('name')<p class="field-error">{{ $message }}</p>@enderror
                        @endif
                    </div>
                    <div>
                        <label for="iap-price-{{ $iap->id }}" class="mb-1 block text-sm font-medium">Price (IDR)</label>
                        <input type="number" id="iap-price-{{ $iap->id }}" name="price" value="{{ $isThisIap ? old('price') : $iap->price }}" required min="0" step="0.01" class="input">
                        @if ($isThisIap)
                            @error('price')<p class="field-error">{{ $message }}</p>@enderror
                        @endif
                    </div>
                </div>

                <div>
                    <label for="iap-type-{{ $iap->id }}" class="mb-1 block text-sm font-medium">Type</label>
                    <select id="iap-type-{{ $iap->id }}" name="type" required class="input">
                        @foreach (['currency', 'item', 'upgrade', 'cosmetic'] as $type)
                            <option value="{{ $type }}" @selected(($isThisIap ? old('type') : $iap->type->value) === $type)>{{ ucfirst($type) }}</option>
                        @endforeach
                    </select>
                    @if ($isThisIap)
                        @error('type')<p class="field-error">{{ $message }}</p>@enderror
                    @endif
                </div>

                <div>
                    <label for="iap-description-{{ $iap->id }}" class="mb-1 block text-sm font-medium">Description <span class="text-faint">(optional)</span></label>
                    <textarea id="iap-description-{{ $iap->id }}" name="description" rows="2" maxlength="1000" class="input">{{ $isThisIap ? old('description') : $iap->description }}</textarea>
                    @if ($isThisIap)
                        @error('description')<p class="field-error">{{ $message }}</p>@enderror
                    @endif
                </div>

                <div class="flex items-center gap-3">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" id="iap-active-{{ $iap->id }}" name="is_active" value="1" @checked($isThisIap ? (bool) old('is_active') : $iap->is_active) class="h-4 w-4 rounded border-border-strong bg-elevated accent-[#1D4ED8]">
                    <label for="iap-active-{{ $iap->id }}" class="text-[16.2px] text-subtle">Active in store</label>
                </div>

                <div>
                    <button type="submit" class="btn-primary">Save IAP</button>
                </div>
            </form>
        @empty
            <p class="card mt-4 p-6 text-[16.2px] text-subtle">No in-app purchases yet.</p>
        @endforelse
    </section>
</x-portal-layout>
