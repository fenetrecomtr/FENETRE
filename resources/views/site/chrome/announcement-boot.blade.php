{{-- Kapatılmış duyuruyu ilk boyamadan önce gizleyen betik; `<head>` içinde, ertelemesiz çalışır (bkz. AnnouncementBoot). --}}
<script data-announcement-boot="{{ $announcementId }}">{!! \App\Site\Rendering\Chrome\AnnouncementBoot::script() !!}</script>
