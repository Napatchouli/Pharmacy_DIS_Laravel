@props(['model', 'label', 'files', 'limits', 'help' => null, 'busy', 'single' => false])

<div class="dis-message-upload" x-data>
    <div>
        <input id="file-{{ $model }}" class="dis-sr-only" wire:model="{{ $model }}" type="file"
            accept="{{ $single ? '.jpg,.jpeg,.png,image/jpeg,image/png' : '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png' }}"
            @unless ($single) multiple @endunless aria-describedby="file-{{ $model }}-help"
            data-validation-field="{{ $model }}" wire:loading.attr="disabled" wire:target="{{ $busy }}" />
        <label class="dis-secondary-button dis-message-upload__picker" for="file-{{ $model }}">
            <x-heroicon-o-paper-clip aria-hidden="true" />
            <span>{{ $label }}</span>
        </label>
    </div>
    <span id="file-{{ $model }}-help" class="dis-field-note">{{ $limits }} @if ($help) {{ $help }} @endif</span>
    <div role="status" class="dis-field-note"><span wire:loading wire:target="{{ $model }}">กำลังอัปโหลดไฟล์…</span></div>
    @if ($files)
        <ul class="dis-message-upload__files" aria-label="ไฟล์ที่เลือก">
            @foreach ($single ? [$files] : $files as $file)
                @continue(! ($file instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile) || ! $file->exists())
                @php($bytes = $file->getSize())
                <li wire:key="{{ $model }}-upload-{{ $file->getFilename() }}">
                    <span>{{ $file->getClientOriginalName() }} <small>{{ $bytes < 1024 ? $bytes . ' B' : number_format($bytes / 1024, 1) . ' KB' }}</small></span>
                    <button class="dis-secondary-button" type="button" x-on:click="$wire.removeUpload(@js($model), @js($file->getFilename()))"
                        aria-label="เอาไฟล์ {{ $file->getClientOriginalName() }} ออก" wire:loading.attr="disabled" wire:target="{{ $model }},{{ $busy }}">เอาออก</button>
                </li>
            @endforeach
        </ul>
    @endif
    @error($model) <span class="dis-error">{{ $message }}</span> @enderror
    @error($model.'.*') <span class="dis-error">{{ $message }}</span> @enderror
</div>
