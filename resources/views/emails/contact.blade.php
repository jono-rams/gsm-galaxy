<h2>New Contact Message from GSM Galaxy</h2>
<p><strong>Name:</strong> {{ $data['name'] }}</p>
<p><strong>Email:</strong> {{ $data['email'] }}</p>
@if (! empty($data['topic']))
<p><strong>Topic:</strong> {{ $data['topic'] }}</p>
@endif
@if (! empty($data['device_model']))
<p><strong>Smartphone Model:</strong> {{ $data['device_model'] }}</p>
@endif
<p><strong>Subject:</strong> {{ $data['subject'] }}</p>
<p><strong>Message:</strong></p>
<p>{{ nl2br(e($data['message'])) }}</p>
