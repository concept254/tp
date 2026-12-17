<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Chart, LineController, BarController, DoughnutController, LineElement, BarElement, ArcElement, PointElement, CategoryScale, LinearScale, Tooltip, Legend, Filler } from 'chart.js';

Chart.register(LineController, BarController, DoughnutController, LineElement, BarElement, ArcElement, PointElement, CategoryScale, LinearScale, Tooltip, Legend, Filler);
Chart.defaults.font.family = '"Public Sans", system-ui, sans-serif';
Chart.defaults.color = '#6b7077';

const props = defineProps({ type: String, data: Object, options: { type: Object, default: () => ({}) }, height: { type: Number, default: 240 } });
const canvas = ref(null);
let chart;

const build = () => {
    chart?.destroy();
    chart = new Chart(canvas.value, {
        type: props.type,
        data: props.data,
        options: { responsive: true, maintainAspectRatio: false, animation: { duration: 600 }, ...props.options },
    });
};
onMounted(build);
watch(() => props.data, build, { deep: true });
onBeforeUnmount(() => chart?.destroy());
</script>
<template>
    <div :style="{ height: height + 'px' }"><canvas ref="canvas" /></div>
</template>
