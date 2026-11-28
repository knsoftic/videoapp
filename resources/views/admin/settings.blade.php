@extends('layouts.admin')

@section('title', 'Settings')

@section('content')
    <form method="POST" action="{{ route('admin.settings.update') }}" class="settings-grid" id="settings-form">
        @csrf
        <div>
            <div class="adm-card">
                <h2>Product</h2>
                <div class="field">
                    <label for="app_name">App name</label>
                    <input id="app_name" name="app_name" class="input" value="{{ old('app_name', $b['app_name']) }}" maxlength="40" required>
                </div>
                <div class="field">
                    <label for="tagline">Tagline</label>
                    <input id="tagline" name="tagline" class="input" value="{{ old('tagline', $b['tagline']) }}" maxlength="120">
                </div>
            </div>

            <div class="adm-card">
                <h2>Colour scheme</h2>
                <div class="presets">
                    @foreach ($presets as $name => [$c1, $c2])
                        <button type="button" class="preset {{ strtolower($b['color_primary']) === strtolower($c1) && strtolower($b['color_secondary']) === strtolower($c2) ? 'active' : '' }}" data-preset="{{ $c1 }},{{ $c2 }}">
                            <span style="background: linear-gradient(135deg, {{ $c1 }}, {{ $c2 }})"></span>{{ $name }}
                        </button>
                    @endforeach
                </div>
                <div class="color-row">
                    <div class="field">
                        <label for="color_primary_text">Main colour</label>
                        <div class="color-field">
                            <input type="color" id="color_primary_pick" value="{{ $b['color_primary'] }}" aria-label="Pick main colour">
                            <input type="text" id="color_primary_text" name="color_primary" value="{{ old('color_primary', $b['color_primary']) }}" maxlength="7" pattern="#[0-9a-fA-F]{6}">
                        </div>
                    </div>
                    <div class="field">
                        <label for="color_secondary_text">Second colour</label>
                        <div class="color-field">
                            <input type="color" id="color_secondary_pick" value="{{ $b['color_secondary'] }}" aria-label="Pick second colour">
                            <input type="text" id="color_secondary_text" name="color_secondary" value="{{ old('color_secondary', $b['color_secondary']) }}" maxlength="7" pattern="#[0-9a-fA-F]{6}">
                        </div>
                    </div>
                </div>
                <div class="field">
                    <label>Theme (pages other than the video feed)</label>
                    <div class="theme-pick">
                        <label><input type="radio" name="theme" value="dark" @checked($b['theme'] === 'dark')><span class="swatch-dark"></span> Dark</label>
                        <label><input type="radio" name="theme" value="light" @checked($b['theme'] === 'light')><span class="swatch-light"></span> Light</label>
                    </div>
                </div>
            </div>

            <div class="adm-card">
                <h2>App &amp; sign-ups</h2>
                <div class="field">
                    <label for="android_url">Android APK download link (optional)</label>
                    <input id="android_url" name="android_url" class="input" value="{{ old('android_url', $b['android_url']) }}" placeholder="https://.../app.apk">
                    <p class="hint" style="margin-top:6px">People can always install the website as an app from the "Get the app" page. If you also make an APK from this website (for example with pwabuilder.com), paste its download link here to show a "Download Android APK" button.</p>
                </div>
                <label class="switch">
                    <span><strong>Allow new sign-ups</strong><br><small class="hint">Turn off to stop new accounts being created.</small></span>
                    <input type="checkbox" name="registration_open" value="1" @checked($b['registration_open'] !== '0')>
                </label>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Save settings</button>
        </div>

        <div class="preview-col">
            <div class="adm-card">
                <h2>Preview</h2>
                <div class="preview-box" id="preview-box">
                    <span class="logo-mark" id="pv-mark"><x-icon name="play" :size="30" /></span>
                    <strong id="pv-name">{{ $b['app_name'] }}</strong>
                    <small id="pv-tag">{{ $b['tagline'] }}</small>
                    <span class="btn btn-primary" id="pv-btn">Follow</span>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    (() => {
        const $ = (id) => document.getElementById(id);
        const valid = (v) => /^#[0-9a-fA-F]{6}$/.test(v);
        const update = () => {
            const a = $('color_primary_text').value, b = $('color_secondary_text').value;
            if (!valid(a) || !valid(b)) return;
            const g = `linear-gradient(135deg, ${a}, ${b})`;
            $('pv-mark').style.background = g;
            $('pv-btn').style.background = g;
            $('pv-name').textContent = $('app_name').value || 'App';
            $('pv-tag').textContent = $('tagline').value;
        };
        ['primary', 'secondary'].forEach((k) => {
            $(`color_${k}_pick`).addEventListener('input', (e) => { $(`color_${k}_text`).value = e.target.value.toUpperCase(); update(); });
            $(`color_${k}_text`).addEventListener('input', (e) => { if (valid(e.target.value)) $(`color_${k}_pick`).value = e.target.value; update(); });
        });
        ['app_name', 'tagline'].forEach((id) => $(id).addEventListener('input', update));
        document.querySelectorAll('[data-preset]').forEach((btn) => btn.addEventListener('click', () => {
            const [a, b] = btn.dataset.preset.split(',');
            $('color_primary_text').value = a; $('color_primary_pick').value = a;
            $('color_secondary_text').value = b; $('color_secondary_pick').value = b;
            document.querySelectorAll('[data-preset]').forEach((x) => x.classList.toggle('active', x === btn));
            update();
        }));
        update();
    })();
</script>
@endpush
