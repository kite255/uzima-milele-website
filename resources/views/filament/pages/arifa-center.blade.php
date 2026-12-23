<x-filament-panels::page>
<x-filament::section heading="Tangazo jipya">
<p>{{ config('arifa.send') && \App\Services\Arifa::project() ? 'Firebase imewashwa.' : 'Arifa ndani ya programu pekee. Firebase imezimwa.' }}</p>
<form wire:submit="schedule" class="space-y-4">
<label class="block">Kichwa<input required maxlength="120" class="block w-full rounded-lg text-gray-900" wire:model="noticeTitle"></label>
<label class="block">Ujumbe<textarea required maxlength="500" class="block w-full rounded-lg text-gray-900" wire:model="message"></textarea></label>
<label class="block">Muda wa Tanzania (acha wazi kwa sasa)<input class="block rounded-lg text-gray-900" type="datetime-local" wire:model="scheduled"></label>
@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
<x-filament::button type="submit" wire:confirm="Chapisha tangazo hili kwa watumiaji?">Panga tangazo</x-filament::button>
</form>
</x-filament::section>
<x-filament::section heading="Ripoti ya arifa">
<p>Accepted inaonyesha Firebase imepokea ombi. Haithibitishi kuwa simu imepokea ujumbe.</p>
@foreach($totals as $total)<span class="mr-4">{{ $total->status }} ({{ $total->n }})</span>@endforeach
<div class="overflow-x-auto"><table class="w-full text-left"><thead><tr><th>Arifa</th><th>Muda (EAT)</th><th>Hali</th><th></th></tr></thead><tbody>
@foreach($entries as $entry)
<tr><td class="py-3">{{ $entry->title }}</td><td>{{ \Carbon\CarbonImmutable::parse($entry->due,'UTC')->setTimezone('Africa/Dar_es_Salaam')->format('d/m/Y H:i') }}</td>
<td>{{ $entry->status }} {{ $entry->http_code }}</td><td>
@if($entry->kind==='general' && $entry->status==='pending')
<button wire:click="withdraw('{{ $entry->id }}')" wire:confirm="Ondoa tangazo hili?">Ondoa</button>
@endif
</td></tr>
@endforeach
</tbody></table></div>
</x-filament::section>
</x-filament-panels::page>
