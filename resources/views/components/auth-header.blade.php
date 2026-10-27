@props([
    'title',
    'description',
])

<div class="flex w-full flex-col text-center">
    <flux:heading size="xl" level="1" class="font-bold text-ink">{{ $title }}</flux:heading>
    <flux:subheading class="text-muted">{{ $description }}</flux:subheading>
</div>
