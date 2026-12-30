@props(['email'])

{{-- Like j*****e@gmail.com --}}
<strong>{{ preg_replace('/^(.)(.*?)(.?@[^@]*)$/u', '$1*****$3', $email ?? '') ?: '***' }}</strong>
