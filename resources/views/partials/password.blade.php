<div class="field">
    <label for="{{ $name }}">{{ $label ?? 'Password' }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="password" autocomplete="{{ $autocomplete ?? 'current-password' }}" @if (!empty($required)) required @endif @if (!empty($minlength)) minlength="{{ $minlength }}" @endif>
    <button class="icon-btn eye" type="button" data-eye aria-label="Show password"><x-icon name="eye"/></button>
    @if (!empty($help))<span class="help">{{ $help }}</span>@endif
</div>
