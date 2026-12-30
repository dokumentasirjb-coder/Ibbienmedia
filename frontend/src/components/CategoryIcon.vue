<script setup>
import { computed } from 'vue'
import {
  Camera,
  Aperture,
  Mic,
  Lightbulb,
  Video,
  Briefcase,
  Box,
} from 'lucide-vue-next'

const props = defineProps({
  name: {
    type: String,
    default: 'Box',
  },
})

const icons = {
  Camera,
  Aperture,
  Mic,
  Lightbulb,
  Video,
  Briefcase,
  Box,
}

const component = computed(() => icons[props.name] || Box)
</script>

<template>
  <component :is="component" />
</template>
