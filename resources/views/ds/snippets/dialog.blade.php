<x-ui.overlay-trigger for="demo-edit" variant="outline">Edit Name</x-ui.overlay-trigger>
<x-ui.dialog id="demo-edit" title="Edit Name" description="The new name appears on future invoices.">
    <x-ui.field for="demo-edit-name" label="Name">
        <x-ui.input id="demo-edit-name" name="name" />
    </x-ui.field>
    <x-slot:footer>
        <form method="dialog"><x-ui.button type="submit">Close</x-ui.button></form>
    </x-slot:footer>
</x-ui.dialog>
