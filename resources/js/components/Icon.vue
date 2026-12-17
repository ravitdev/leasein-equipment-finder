<script setup>
defineProps({ name: String })

const paths = {
    search: 'M20.5 20.5 16 16 M18 10.5a7.5 7.5 0 1 1-15 0 7.5 7.5 0 1 1 15 0',
    clipboard: 'M9 4H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-4 M9 2h6v5H9z M8 12h8 M8 16h8',
    copy: 'M9 5V3h6v4H9V5H7v14h13V5h-5 M4 8H3v14h13',
    alert: 'M10.3 4a2 2 0 0 1 3.4 0l8 14a2 2 0 0 1-1.7 3H4a2 2 0 0 1-1.7-3z M12 9v4 M12 17v.1',
    check: 'm5 12 4 4 10-10',
    left: 'm15 5-7 7 7 7',
    right: 'm9 5 7 7-7 7',
}
</script>

<template>
    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none"
        stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path :d="paths[name]" />
    </svg>
</template>
