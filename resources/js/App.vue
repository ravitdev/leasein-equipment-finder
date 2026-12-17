<script setup>
import { ref } from 'vue'
import Button from 'primevue/button'

const clicks = ref(0)
</script>

<template>
    <main>
        <h1>Consulta de equipos</h1>
        <p>Entorno de desarrollo configurado</p>
        <Button :label="`Clics: ${clicks}`" @click="clicks++" />
    </main>
</template>

<style scoped>
main {
    margin: 12vh auto;
    max-width: 32rem;
    padding: 1.5rem;
    color: #183247;
    font-family: system-ui, sans-serif;
}

p {
    margin-bottom: 1.5rem;
}
</style>
