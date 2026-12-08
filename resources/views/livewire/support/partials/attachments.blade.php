{{-- Seçilen (yüklenmiş, henüz gönderilmemiş) ekler: talep formu ve yanıt formu ortak kullanır. Veri: $attachmentRows. --}}
@if ($attachmentRows !== [])
    <ul class="ui-attachments" aria-label="{{ __('ds_primitives.attachments') }}">
        @foreach ($attachmentRows as $row)
            <x-ui.attachment
                :name="$row['name']"
                :size="$row['size']"
                :status="$row['error'] ? 'error' : 'ready'"
                :message="$row['error']"
                :remove-label="$row['removeLabel']"
                removable
                wire:click="removeAttachment({{ $row['index'] }})"
                wire:key="attachment-{{ $row['index'] }}"
            />
        @endforeach
    </ul>
@endif
