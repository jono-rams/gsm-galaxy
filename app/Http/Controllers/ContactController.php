<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactRequest;
use App\Mail\ContactMessage;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    /**
     * Available technical support and sales inquiry topics.
     *
     * @var list<string>
     */
    public const array TOPICS = [
        'AWS Band 4 / Global ROM Verification',
        'Smartphone Stock & Pre-Order Inquiry',
        'Warranty & Technical Support',
        'Order & Delivery Support',
        'General Inquiry',
    ];

    /**
     * Display the Contact Us support form with topic and smartphone model selectors.
     */
    public function index(Request $request): View
    {
        $devices = Product::where('status', 'active')
            ->orderBy('brand_name')
            ->orderBy('model_name')
            ->get(['id', 'brand_name', 'model_name', 'title']);

        $selectedTopic = (string) $request->query('topic', '');
        if (! in_array($selectedTopic, self::TOPICS, true)) {
            $selectedTopic = '';
        }

        return view('contact', [
            'topics' => self::TOPICS,
            'devices' => $devices,
            'selectedTopic' => $selectedTopic,
        ]);
    }

    /**
     * Validate and dispatch the customer support email via Resend.
     */
    public function store(StoreContactRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Mail::to('jonathan@jono-rams.work')->send(new ContactMessage($validated));

        return redirect()
            ->route('contact.index')
            ->with('alert_success', 'Your message has been sent successfully. Our technical support team will reply soon!');
    }
}
