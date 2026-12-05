@extends('layouts.app')

@section('content')
<div class="bg-brand-light py-10">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-2xl sm:text-3xl font-bold text-brand-dark">Contact Technical Support</h1>
            <p class="mt-2 text-sm text-gray-600">
                Have questions about Digicel/Bmobile AWS Band 4 compatibility, Global/EEA/CN ROMs, stock availability, or an existing order? Send our Trinidad &amp; Tobago team a message.
            </p>
        </div>

        <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
            <div class="p-6">
                <form action="{{ route('contact.store') }}" method="POST" class="space-y-5">
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="name" class="block text-xs font-medium text-gray-700">Your Name</label>
                            <input
                                type="text"
                                name="name"
                                id="name"
                                autocomplete="name"
                                value="{{ old('name', Auth::user()?->name) }}"
                                class="mt-1 block w-full rounded-lg border-gray-300 focus:border-brand-purple focus:ring-brand-purple text-sm @error('name') border-red-500 @enderror"
                                required
                            >
                            @error('name')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="block text-xs font-medium text-gray-700">Email Address</label>
                            <input
                                type="email"
                                name="email"
                                id="email"
                                autocomplete="email"
                                value="{{ old('email', Auth::user()?->email) }}"
                                class="mt-1 block w-full rounded-lg border-gray-300 focus:border-brand-purple focus:ring-brand-purple text-sm @error('email') border-red-500 @enderror"
                                required
                            >
                            @error('email')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="topic" class="block text-xs font-medium text-gray-700">Inquiry Topic</label>
                            <select
                                name="topic"
                                id="topic"
                                class="mt-1 block w-full rounded-lg border-gray-300 focus:border-brand-purple focus:ring-brand-purple text-sm @error('topic') border-red-500 @enderror"
                                required
                            >
                                <option value="">Select a topic...</option>
                                @foreach ($topics as $topic)
                                    <option value="{{ $topic }}" @selected(old('topic', $selectedTopic) === $topic)>{{ $topic }}</option>
                                @endforeach
                            </select>
                            @error('topic')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="device_model" class="block text-xs font-medium text-gray-700">Smartphone Model (Optional)</label>
                            <select
                                name="device_model"
                                id="device_model"
                                class="mt-1 block w-full rounded-lg border-gray-300 focus:border-brand-purple focus:ring-brand-purple text-sm @error('device_model') border-red-500 @enderror"
                            >
                                <option value="">General / Not model-specific</option>
                                @foreach ($devices as $device)
                                    @php
                                        $label = $device->brand_name.' — '.($device->model_name ?? $device->title);
                                    @endphp
                                    <option value="{{ $label }}" @selected(old('device_model') === $label)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('device_model')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="subject" class="block text-xs font-medium text-gray-700">Subject</label>
                        <input
                            type="text"
                            name="subject"
                            id="subject"
                            value="{{ old('subject') }}"
                            placeholder="e.g. Confirming Digicel AWS Band 4 on Xiaomi 13T Pro Global ROM"
                            class="mt-1 block w-full rounded-lg border-gray-300 focus:border-brand-purple focus:ring-brand-purple text-sm @error('subject') border-red-500 @enderror"
                            required
                        >
                        @error('subject')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="message" class="block text-xs font-medium text-gray-700">Message</label>
                        <textarea
                            name="message"
                            id="message"
                            rows="5"
                            placeholder="Tell us what you need help with..."
                            class="mt-1 block w-full rounded-lg border-gray-300 focus:border-brand-purple focus:ring-brand-purple text-sm @error('message') border-red-500 @enderror"
                            required
                        >{{ old('message') }}</textarea>
                        @error('message')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <button type="submit" class="w-full flex justify-center py-2.5 px-4 rounded-lg text-sm font-semibold text-white bg-brand-purple hover:bg-purple-900 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-purple transition">
                            Send Message
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
