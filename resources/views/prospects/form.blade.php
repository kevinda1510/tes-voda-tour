<x-layouts.app title="{{ $prospect->exists ? 'Edit Prospek' : 'Tambah Prospek' }}" breadcrumb="Database Prospek & Klien">
    <div class="mx-auto max-w-5xl space-y-5">
        <div>
            <a href="{{ route('prospects.index') }}" class="text-sm font-medium text-[#64748B] hover:text-[#12334F]">← Kembali ke Database Prospek</a>
            <h1 class="mt-3 text-2xl font-bold text-[#12334F]">{{ $prospect->exists ? 'Edit Prospek' : 'Tambah Prospek' }}</h1>
        </div>

        <form method="POST" action="{{ $prospect->exists ? route('prospects.update', $prospect) : route('prospects.store') }}" class="space-y-5 rounded-xl border border-[#E5E9ED] bg-white p-5 shadow-sm">
            @csrf
            @if($prospect->exists)
                @method('PUT')
            @endif

            @if($errors->any())
                <div class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">
                    <p class="font-semibold">Periksa kembali data yang diisi:</p>
                    <ul class="mt-1 list-inside list-disc">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @unless($prospect->exists)
                <p class="rounded-lg bg-blue-50 px-3 py-2 text-sm text-blue-800">Pencatat otomatis diisi dari akun karyawan yang sedang masuk.</p>
            @endunless

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label for="inquiry_date" class="mb-1 block text-xs font-semibold text-[#64748B]">Tanggal mulai bertanya *</label>
                    <input id="inquiry_date" type="date" name="inquiry_date" required value="{{ old('inquiry_date', $prospect->inquiry_date?->format('Y-m-d') ?? now()->toDateString()) }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    @error('inquiry_date')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="name" class="mb-1 block text-xs font-semibold text-[#64748B]">Nama klien / prospek *</label>
                    <input id="name" type="text" name="name" required maxlength="255" value="{{ old('name', $prospect->name) }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="lead_source" class="mb-1 block text-xs font-semibold text-[#64748B]">Sumber leads</label>
                    <input id="lead_source" type="text" name="lead_source" maxlength="255" value="{{ old('lead_source', $prospect->lead_source) }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="whatsapp" class="mb-1 block text-xs font-semibold text-[#64748B]">Nomor WhatsApp</label>
                    <input id="whatsapp" type="text" name="whatsapp" maxlength="40" value="{{ old('whatsapp', $prospect->whatsapp) }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="thread" class="mb-1 block text-xs font-semibold text-[#64748B]">Social Media (Thread)</label>
                    <input id="thread" type="text" name="thread" maxlength="255" value="{{ old('thread', $prospect->thread) }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="instagram" class="mb-1 block text-xs font-semibold text-[#64748B]">Social Media (Instagram)</label>
                    <input id="instagram" type="text" name="instagram" maxlength="255" value="{{ old('instagram', $prospect->instagram) }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="facebook" class="mb-1 block text-xs font-semibold text-[#64748B]">Social Media (Facebook)</label>
                    <input id="facebook" type="text" name="facebook" maxlength="255" value="{{ old('facebook', $prospect->facebook) }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="city" class="mb-1 block text-xs font-semibold text-[#64748B]">Kota / domisili</label>
                    <input id="city" type="text" name="city" maxlength="120" value="{{ old('city', $prospect->city) }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="product_origin" class="mb-1 block text-xs font-semibold text-[#64748B]">Produk asal *</label>
                    <select id="product_origin" name="product_origin" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        <option value="">Pilih produk asal</option>
                        @foreach($productOrigins as $productOrigin)
                            <option value="{{ $productOrigin }}" @selected(old('product_origin', $prospect->product_origin) === $productOrigin)>{{ $productOrigin }}</option>
                        @endforeach
                    </select>
                    @error('product_origin')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="estimated_amount" class="mb-1 block text-xs font-semibold text-[#64748B]">Estimasi nilai (Rp)</label>
                    <input id="estimated_amount" type="number" name="estimated_amount" min="0" step="1" value="{{ old('estimated_amount', $prospect->estimated_amount ?? 0) }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    @error('estimated_amount')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="status" class="mb-1 block text-xs font-semibold text-[#64748B]">Status *</label>
                    <select id="status" name="status" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        <option value="">Pilih status</option>
                        @foreach($statuses as $status)
                            <option value="{{ $status }}" @selected(old('status', $prospect->status ?? 'Lead Baru') === $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                    @error('status')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="last_follow_up" class="mb-1 block text-xs font-semibold text-[#64748B]">Follow-up terakhir</label>
                    <input id="last_follow_up" type="date" name="last_follow_up" value="{{ old('last_follow_up', $prospect->last_follow_up?->format('Y-m-d')) }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="needs" class="mb-1 block text-xs font-semibold text-[#64748B]">Kebutuhan layanan / produk *</label>
                    <textarea id="needs" name="needs" rows="3" required maxlength="5000" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">{{ old('needs', $prospect->needs) }}</textarea>
                    @error('needs')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="lost_reason" class="mb-1 block text-xs font-semibold text-[#64748B]">Alasan tidak jadi / batal</label>
                    <textarea id="lost_reason" name="lost_reason" rows="3" maxlength="2000" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">{{ old('lost_reason', $prospect->lost_reason) }}</textarea>
                    @error('lost_reason')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="notes" class="mb-1 block text-xs font-semibold text-[#64748B]">Catatan tambahan</label>
                    <textarea id="notes" name="notes" rows="3" maxlength="5000" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">{{ old('notes', $prospect->notes) }}</textarea>
                </div>
            </div>

            <div class="flex flex-wrap justify-end gap-3 border-t border-[#E5E9ED] pt-4">
                <a href="{{ route('prospects.index') }}" class="rounded-lg border border-[#E5E9ED] px-4 py-2.5 text-sm font-semibold text-[#64748B] hover:bg-slate-50">Batal</a>
                <button type="submit" class="rounded-lg bg-[#12334F] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#1B4668]">{{ $prospect->exists ? 'Simpan Perubahan' : 'Simpan Prospek' }}</button>
            </div>
        </form>
    </div>
</x-layouts.app>
