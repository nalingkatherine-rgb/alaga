<section class="preference-panel" aria-label="{{ __('Display settings') }}">
  <form method="POST" action="{{ route('locale.update') }}" class="language-form">
    @csrf
    <label class="visually-hidden" for="interface-locale">{{ __('Language / Wika') }}</label>
    <select id="interface-locale" name="locale" class="form-select form-select-sm">
      <option value="en" @selected(app()->getLocale() === 'en')>{{ __('English') }}</option>
      <option value="fil" @selected(app()->getLocale() === 'fil')>{{ __('Filipino') }}</option>
    </select>
    <button class="btn btn-sm btn-outline-secondary" type="submit">{{ __('Apply') }}</button>
  </form>
  <div class="display-controls" role="group" aria-label="{{ __('Display settings') }}">
    <span class="display-label">{{ __('Text size') }}</span>
    <button class="btn btn-sm btn-outline-secondary" type="button" data-font-smaller aria-label="{{ __('Decrease text size') }}">A−</button>
    <button class="btn btn-sm btn-outline-secondary" type="button" data-font-larger aria-label="{{ __('Increase text size') }}">A+</button>
    <button class="btn btn-sm btn-outline-secondary" type="button" data-contrast-toggle aria-label="{{ __('Toggle high contrast') }}" aria-pressed="false">{{ __('High contrast') }}</button>
  </div>
</section>
