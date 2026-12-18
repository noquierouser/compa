{{-- The menu that replaces a top navigation starts closed, once per browser and panel. Runs before Filament reads the state. --}}
<script>
    (() => {
        const key = @js('compa:menu-closed:'.$panel)

        try {
            if (localStorage.getItem(key) !== null) return

            localStorage.setItem(key, 'true')
            localStorage.setItem('filament:sidebar:open', 'false')
            localStorage.setItem('filament:sidebar:desktop_open', 'false')
        } catch {
            // Without storage the menu keeps the state Filament gives it.
        }
    })()
</script>
