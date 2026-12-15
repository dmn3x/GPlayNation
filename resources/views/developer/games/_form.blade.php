@php
    $isGameForm = ! old('_iap_form');
    $removedScreenshots = $isGameForm
        ? array_map('intval', (array) old('remove_screenshots', []))
        : [];
    $isVercel = filter_var(
        ($_SERVER['VERCEL'] ?? '') !== '' ? $_SERVER['VERCEL'] : (($_ENV['VERCEL'] ?? '') !== '' ? $_ENV['VERCEL'] : getenv('VERCEL')),
        FILTER_VALIDATE_BOOL,
    );
@endphp
<div class="card mt-6 max-w-2xl space-y-4 p-6">
    <div>
        <label for="name" class="mb-1 block text-sm font-medium">Game title</label>
        <input type="text" id="name" name="name" value="{{ $isGameForm ? old('name', $game->name ?? '') : ($game->name ?? '') }}" required maxlength="150" class="input">
        @if ($isGameForm)
            @error('name')<p class="field-error">{{ $message }}</p>@enderror
        @endif
    </div>

    <div>
        <label for="description" class="mb-1 block text-sm font-medium">Description</label>
        <textarea id="description" name="description" rows="5" required maxlength="5000" class="input">{{ $isGameForm ? old('description', $game->description ?? '') : ($game->description ?? '') }}</textarea>
        @if ($isGameForm)
            @error('description')<p class="field-error">{{ $message }}</p>@enderror
        @endif
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="genre" class="mb-1 block text-sm font-medium">Genre</label>
            <select id="genre" name="genre" required class="input">
                @foreach ($genres as $genre)
                    <option value="{{ $genre }}" @selected(($isGameForm ? old('genre', $game->genre ?? '') : ($game->genre ?? '')) === $genre)>{{ $genre }}</option>
                @endforeach
            </select>
            @if ($isGameForm)
                @error('genre')<p class="field-error">{{ $message }}</p>@enderror
            @endif
        </div>
        <div>
            <label for="price" class="mb-1 block text-sm font-medium">Price (IDR)</label>
            <input type="number" id="price" name="price" value="{{ $isGameForm ? old('price', $game->price ?? '') : ($game->price ?? '') }}" required min="0" max="999999999" step="0.01" class="input">
            @if ($isGameForm)
                @error('price')<p class="field-error">{{ $message }}</p>@enderror
            @endif
        </div>
    </div>

    <div>
        <label for="trailer_url" class="mb-1 block text-sm font-medium">Trailer URL <span class="text-faint">(optional)</span></label>
        <input type="url" id="trailer_url" name="trailer_url" value="{{ $isGameForm ? old('trailer_url', $game->trailer_url ?? '') : ($game->trailer_url ?? '') }}" maxlength="255" class="input">
        @if ($isGameForm)
            @error('trailer_url')<p class="field-error">{{ $message }}</p>@enderror
        @endif
    </div>

    <div>
        <label for="cover" class="mb-1 block text-sm font-medium">Cover image</label>
        @isset($game)
            <img src="{{ \App\Support\Media::url($game->cover_path) }}" alt="Current cover" class="mb-2 h-28 w-48 rounded-xl object-cover">
        @endisset
        <input type="file" id="cover" name="cover" accept=".jpg,.jpeg,.png,.webp" @if(! isset($game)) required @endif class="input">
        <p id="cover-client-error" role="alert" class="field-error hidden"></p>
        @if ($isGameForm)
            @error('cover')<p class="field-error">{{ $message }}</p>@enderror
        @endif
    </div>

    <div>
        <label for="screenshots" class="mb-1 block text-sm font-medium">
            Screenshots <span class="text-faint">(up to 5 total{{ isset($game) ? ' · '.$game->screenshots->count().'/5 saved' : '' }})</span>
        </label>
        @isset($game)
            @if ($game->screenshots->isNotEmpty())
                <div class="mb-3 flex flex-wrap gap-3">
                    @foreach ($game->screenshots as $shot)
                        <div class="overflow-hidden rounded-lg border border-border bg-bg">
                            <img src="{{ \App\Support\Media::url($shot->path) }}" alt="Screenshot {{ $loop->iteration }}" class="h-16 w-28 object-cover">
                            <label class="flex cursor-pointer items-center gap-1.5 px-2 py-1 text-xs text-subtle hover:text-fg">
                                <input type="checkbox" name="remove_screenshots[]" value="{{ $shot->id }}" @checked(in_array($shot->id, $removedScreenshots, true)) class="h-3.5 w-3.5 rounded border-border-strong bg-elevated accent-[#E7000B]">
                                <span>Remove</span>
                            </label>
                        </div>
                    @endforeach
                </div>
            @endif
        @endisset
        <input type="file" id="screenshots" name="screenshots[]" accept="image/*" multiple data-existing-count="{{ isset($game) ? $game->screenshots->count() : 0 }}" class="input">
        <p id="screenshots-client-error" role="alert" class="field-error hidden"></p>
        @if ($isGameForm)
            @error('screenshots')<p class="field-error">{{ $message }}</p>@enderror
            @error('screenshots.*')<p class="field-error">{{ $message }}</p>@enderror
        @endif
    </div>

    <div id="build" class="scroll-mt-8">
        <label for="file" class="mb-1 block text-sm font-medium">Installer file</label>
        <input type="file" id="file" name="file" accept=".zip,.7z,.rar,.gz" data-max-request-bytes="{{ $isVercel ? 4400000 : 0 }}" @if(! isset($game)) required @endif class="input">
        <p class="mt-1 text-sm text-faint">zip/7z/rar/gz, max 50 MB</p>
        <p id="file-client-error" role="alert" class="field-error hidden"></p>
        @if ($isGameForm)
            @error('file')<p class="field-error">{{ $message }}</p>@enderror
        @endif
    </div>
</div>
<script>
    (function () {
        var coverInput = document.getElementById('cover');
        var coverError = document.getElementById('cover-client-error');
        var screenshotsInput = document.getElementById('screenshots');
        var screenshotsError = document.getElementById('screenshots-client-error');
        var fileInput = document.getElementById('file');
        var fileError = document.getElementById('file-client-error');
        var form = (coverInput && coverInput.closest('form')) || (fileInput && fileInput.closest('form'));

        if (!form) {
            return;
        }

        var maxImageBytes = 2 * 1024 * 1024;
        var maxInstallerBytes = 50 * 1024 * 1024;
        var maxRequestBytes = parseInt((fileInput && fileInput.getAttribute('data-max-request-bytes')) || '0', 10) || 0;
        var allowedCoverExts = ['jpg', 'jpeg', 'png', 'webp'];
        var allowedScreenshotExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        var allowedInstallerExts = ['zip', '7z', 'rar', 'gz'];

        function extOf(file) {
            var name = (file && file.name) ? String(file.name) : '';
            var dot = name.lastIndexOf('.');
            return dot >= 0 ? name.slice(dot + 1).toLowerCase() : '';
        }

        function setError(el, msg) {
            if (!el) return false;
            el.textContent = msg || '';
            el.classList.toggle('hidden', !msg);
            return Boolean(msg);
        }

        function validateCover() {
            var f = coverInput && coverInput.files && coverInput.files[0];
            if (f && allowedCoverExts.indexOf(extOf(f)) === -1) {
                return setError(coverError, 'The cover field must be a file of type: jpg, jpeg, png, webp.');
            }
            if (f && f.size > maxImageBytes) {
                return setError(coverError, 'The cover field must not be greater than 2048 kilobytes (2 MB).');
            }
            return setError(coverError, '');
        }

        function validateScreenshots() {
            if (!screenshotsInput) return false;
            var files = screenshotsInput.files ? Array.prototype.slice.call(screenshotsInput.files) : [];
            for (var i = 0; i < files.length; i++) {
                if (allowedScreenshotExts.indexOf(extOf(files[i])) === -1) {
                    return setError(screenshotsError, 'Each screenshot must be a valid image file (jpg, jpeg, png, webp, gif).');
                }
                if (files[i].size > maxImageBytes) {
                    return setError(screenshotsError, 'Each screenshot must not be greater than 2048 kilobytes (2 MB).');
                }
            }
            var existing = parseInt(screenshotsInput.getAttribute('data-existing-count') || '0', 10) || 0;
            var checkedRemove = form.querySelectorAll('input[name="remove_screenshots[]"]:checked').length;
            var remaining = Math.max(0, existing - checkedRemove);
            if (remaining + files.length > 5) {
                return setError(screenshotsError, 'A game may have at most 5 screenshots in total.');
            }
            return setError(screenshotsError, '');
        }

        function validateInstaller() {
            var f = fileInput && fileInput.files && fileInput.files[0];
            if (f && allowedInstallerExts.indexOf(extOf(f)) === -1) {
                return setError(fileError, 'The file field must be a file of type: zip, 7z, rar, gz.');
            }
            if (f && f.size > maxInstallerBytes) {
                return setError(fileError, 'The file field must not be greater than 51200 kilobytes (50 MB).');
            }
            return setError(fileError, '');
        }

        function totalSelectedBytes() {
            var total = 0;
            if (coverInput && coverInput.files && coverInput.files[0]) total += coverInput.files[0].size;
            if (fileInput && fileInput.files && fileInput.files[0]) total += fileInput.files[0].size;
            if (screenshotsInput && screenshotsInput.files) {
                for (var i = 0; i < screenshotsInput.files.length; i++) {
                    total += screenshotsInput.files[i].size;
                }
            }
            return total;
        }

        if (coverInput) coverInput.addEventListener('change', validateCover);
        if (screenshotsInput) screenshotsInput.addEventListener('change', validateScreenshots);
        if (fileInput) fileInput.addEventListener('change', validateInstaller);
        form.querySelectorAll('input[name="remove_screenshots[]"]').forEach(function (cb) {
            cb.addEventListener('change', validateScreenshots);
        });

        form.addEventListener('submit', function (event) {
            var hasCoverErr = validateCover();
            var hasShotErr = validateScreenshots();
            var hasFileErr = validateInstaller();

            if (!hasFileErr && maxRequestBytes > 0 && totalSelectedBytes() > maxRequestBytes) {
                hasFileErr = setError(fileError, 'Total upload size exceeds the serverless hosting limit (4.2 MB). Please choose a smaller archive or compress your images.');
            }

            if (hasCoverErr || hasShotErr || hasFileErr) {
                event.preventDefault();
                if (hasCoverErr && coverInput) {
                    coverInput.focus();
                } else if (hasShotErr && screenshotsInput) {
                    screenshotsInput.focus();
                } else if (hasFileErr && fileInput) {
                    fileInput.focus();
                }
            }
        });
    })();
</script>
