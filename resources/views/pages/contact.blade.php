@extends('layouts.app')
@section('title', 'Contact Ediary')

@section('description', 'Questions, bug reports or feature ideas? Send a message about Ediary and we\'ll get back to you as soon as we can.')

@push('head')
    <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@type": "WebPage",
            "name": "Contact Us - Ediary",
            "url": "https://ediary.shakiltech.com/contact",
            "description": "Contact the Ediary support team for bug reports, feature requests, suggestions, or inquiries. Use the contact form for quick support.",
            "mainEntity": {
                "@type": "ContactPage",
                "contactOption": "support",
                "email": "mailto:support@ediary.shakiltech.com",
                "contactType": "Customer Support",
                "areaServed": "Worldwide",
                "availableLanguage": "English"
            },
            "potentialAction": {
                "@type": "CommunicateAction",
                "target": {
                    "@type": "EntryPoint",
                    "urlTemplate": "https://ediary.shakiltech.com/contact",
                    "actionApplication": {
                        "@type": "WebApplication",
                        "name": "Ediary Contact Form",
                        "operatingSystem": "All",
                        "applicationCategory": "BusinessApplication",
                        "offers": {
                            "@type": "Offer",
                            "price": "0",
                            "priceCurrency": "USD"
                        }
                    }
                },
                "name": "Submit Contact Form"
            }
        }
    </script>
@endpush
@section('content')
    <x-auth-card title="Contact us">
        <form method="POST" action="{{ route('contact.send') }}" class="space-y-5" data-busy-submit>
            @csrf
            <x-form.spam-trap />
            <div>
                <x-form.label for="name">Name</x-form.label>
                <x-form.input id="name" name="name" autocomplete="name" required class="min-h-12" />
                <x-form.error name="name" />
            </div>
            <x-form.email />
            <div>
                <x-form.label for="message">Message</x-form.label>
                <textarea
                    id="message"
                    name="message"
                    rows="6"
                    required
                    class="auto-grow field"
                >{{ old('message') }}</textarea>
                <x-form.error name="message" />
            </div>
            <x-button size="lg" type="submit" class="w-full">Send message</x-button>
        </form>
    </x-auth-card>
@endsection
