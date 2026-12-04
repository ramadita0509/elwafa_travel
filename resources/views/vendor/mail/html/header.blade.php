@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<img src="{{ asset('images/brand/elwafa-logo.png') }}" class="logo" alt="{{ trim(strip_tags($slot)) }}" style="height: 56px; width: auto; max-height: 56px;">
</a>
</td>
</tr>
