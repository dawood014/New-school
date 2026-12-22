@php $parent = $parent ?? null; @endphp
<div class="grid gap-4 md:grid-cols-2">
    <div><label class="mb-1 block text-sm font-medium">First name</label><input class="erp-input" name="first_name" value="{{ old('first_name', $parent?->first_name ?? '') }}" required></div>
    <div><label class="mb-1 block text-sm font-medium">Last name</label><input class="erp-input" name="last_name" value="{{ old('last_name', $parent?->last_name ?? '') }}" required></div>
    <div><label class="mb-1 block text-sm font-medium">Phone</label><input class="erp-input" name="phone" value="{{ old('phone', $parent?->phone ?? '') }}" required></div>
    <div><label class="mb-1 block text-sm font-medium">Email</label><input class="erp-input" type="email" name="email" value="{{ old('email', $parent?->email ?? '') }}"></div>
    <div><label class="mb-1 block text-sm font-medium">Occupation</label><input class="erp-input" name="occupation" value="{{ old('occupation', $parent?->occupation ?? '') }}"></div>
    <div>
        <label class="mb-1 block text-sm font-medium">Relation</label>
        <select class="erp-input" name="relation">
            @foreach (['father','mother','guardian'] as $relation)
                <option value="{{ $relation }}" @selected(old('relation', $parent?->relation ?? 'guardian') === $relation)>{{ ucfirst($relation) }}</option>
            @endforeach
        </select>
    </div>
    <div class="md:col-span-2"><label class="mb-1 block text-sm font-medium">Address</label><textarea class="erp-input" name="address">{{ old('address', $parent?->address ?? '') }}</textarea></div>
    <div>
        <label class="mb-1 block text-sm font-medium">Status</label>
        <select class="erp-input" name="status">
            <option value="active" @selected(old('status', $parent?->status ?? 'active') === 'active')>Active</option>
            <option value="inactive" @selected(old('status', $parent?->status ?? 'active') === 'inactive')>Inactive</option>
        </select>
    </div>
    @unless(isset($parent))
        <div class="flex items-center gap-2"><input type="checkbox" name="create_login" value="1"><span class="text-sm">Create parent login</span></div>
        <div><label class="mb-1 block text-sm font-medium">Login password</label><input class="erp-input" type="password" name="password"></div>
    @endunless
</div>
