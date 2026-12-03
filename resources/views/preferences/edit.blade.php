@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">{{ __('Preferences') }}</div>
                <div class="card-body">
                    @if (session('status'))
                        <div class="alert alert-success" role="alert">{{ session('status') }}</div>
                    @endif

                    <form method="POST" action="{{ route('preferences.update', [], false) }}">
                        @csrf
                        @method('PUT')

                        <fieldset class="row mb-3">
                            <legend class="col-md-4 col-form-label text-md-end fs-6 pt-0">{{ __('Theme') }}</legend>
                            <div class="col-md-6">
                                @foreach ($themes as $theme)
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input @error('theme') is-invalid @enderror" type="radio" name="theme" id="theme-{{ $theme }}" value="{{ $theme }}" @checked(old('theme', $user->theme) === $theme)>
                                        <label class="form-check-label" for="theme-{{ $theme }}">{{ __(ucfirst($theme)) }}</label>
                                    </div>
                                @endforeach
                                @error('theme')
                                    <div class="text-danger small" role="alert"><strong>{{ $message }}</strong></div>
                                @enderror
                            </div>
                        </fieldset>

                        <div class="row mb-3">
                            <label for="font_size" class="col-md-4 col-form-label text-md-end">{{ __('Note Font Size') }}</label>
                            <div class="col-md-6">
                                <select id="font_size" name="font_size" class="form-select @error('font_size') is-invalid @enderror">
                                    @foreach ($fontSizes as $fontSize)
                                        <option value="{{ $fontSize }}" @selected(old('font_size', $user->font_size) === $fontSize)>{{ __(ucfirst($fontSize)) }}</option>
                                    @endforeach
                                </select>
                                @error('font_size')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>

                        <div class="row mb-3">
                            <label for="default_color" class="col-md-4 col-form-label text-md-end">{{ __('Default Note Color') }}</label>
                            <div class="col-md-6">
                                <input id="default_color" type="color" class="form-control form-control-color @error('default_color') is-invalid @enderror" name="default_color" value="{{ old('default_color', $user->default_color) }}">
                                @error('default_color')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>

                        <div class="row mb-0">
                            <div class="col-md-6 offset-md-4">
                                <button type="submit" class="btn btn-primary">{{ __('Save Preferences') }}</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
