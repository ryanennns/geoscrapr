import { Chart } from "chart.js";

export function useRatingChart() {
    const renderRangeChart = (
        canvasRef,
        snapshot,
        isTeamChart = false,
        instanceRef,
        dark = false,
    ) => {
        if (!snapshot || !canvasRef?.value) {
            return;
        }

        const entries = Object.entries(snapshot.buckets);

        let numberOfElementsToTrimOffTheEnd = 0;
        const reversedEntries = [...entries].reverse();
        for (let i = 0; i < entries.length; i++) {
            if (reversedEntries[i][1] > 0) {
                numberOfElementsToTrimOffTheEnd = i;
                break;
            }
        }

        let numberOfElementsToTrimOffTheStart = 0;
        for (let i = 0; i < entries.length; i++) {
            if (entries[i][1] > 0) {
                numberOfElementsToTrimOffTheStart = i;
                break;
            }
        }

        const trimmedEntries = entries.slice(
            numberOfElementsToTrimOffTheStart,
            entries.length - numberOfElementsToTrimOffTheEnd,
        );

        const labels = trimmedEntries.map(([key]) => key);
        const data = trimmedEntries.map(([, val]) => val);

        const numericLabels = labels.map((label) =>
            parseInt(label.match(/\d+/)?.[0] || "0", 10),
        );
        const min = Math.min(...numericLabels);
        const max = Math.max(...numericLabels);

        const backgroundColors = numericLabels.map((r) => {
            const norm = (r - min) / (max - min || 1);
            return rampColor(isTeamChart, norm, dark);
        });
        const borderColors = backgroundColors;

        if (instanceRef.value) {
            instanceRef.value.destroy();
        }

        const { tickColor, gridColor } = themeColors(dark);
        const { labelColor } = themeColors(dark);

        instanceRef.value = new Chart(canvasRef.value, {
            type: "bar",
            data: {
                labels,
                datasets: [
                    {
                        data,
                        backgroundColor: backgroundColors,
                        borderColor: borderColors,
                        borderWidth: 0,
                        borderRadius: 6,
                        borderSkipped: "bottom",
                        maxBarThickness: 64,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    tooltip: {
                        enabled: true,
                        ...tooltipStyle(dark),
                        callbacks: {
                            title: (items) => `Rating Range: ${items[0].label}`,
                            label: (ctx) =>
                                `Players: ${ctx.raw.toLocaleString()}`,
                        },
                    },
                    legend: { display: false },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: gridColor },
                        ticks: {
                            font: { size: 11 },
                            color: tickColor,
                            padding: 8,
                        },
                    },
                    x: {
                        grid: { display: false },
                        border: { color: gridColor },
                        ticks: {
                            font: { size: 11 },
                            maxRotation: 45,
                            minRotation: 0,
                            color: tickColor,
                        },
                    },
                },
                animation: {
                    duration: 1000,
                    easing: "easeOutQuart",
                },
            },
            plugins: [
                {
                    id: "bar-value-labels",
                    afterDatasetsDraw(chart) {
                        if (window.innerWidth <= 675) {
                            return;
                        }

                        const {
                            ctx,
                            scales: { x, y },
                        } = chart;
                        ctx.save();
                        chart.data.datasets[0].data.forEach((value, i) => {
                            ctx.fillStyle = labelColor;
                            ctx.font = `600 11px ${Chart.defaults.font.family}`;
                            ctx.textAlign = "center";
                            ctx.fillText(
                                formatNumber(Number(value)),
                                x.getPixelForValue(i),
                                y.getPixelForValue(value) - 6,
                            );
                        });
                        ctx.restore();
                    },
                },
            ],
        });
    };

    const renderPercentileChart = (
        canvasRef,
        snapshot,
        isTeamChart = false,
        instanceRef,
        dark = false,
    ) => {
        if (!snapshot || !canvasRef?.value) {
            return;
        }

        const entries = Object.entries(snapshot.buckets);
        const nonZeroEntries = entries.filter(([, v]) => v > 0);

        const labels = nonZeroEntries.map(([key]) => key);
        const data = nonZeroEntries.map(([, val]) => val);

        const numericLabels = labels.map((label) => parseFloat(label));
        const min = Math.min(...numericLabels);
        const max = Math.max(...numericLabels);

        const backgroundColors = numericLabels.map((percentile) => {
            const norm = (percentile - min) / (max - min || 1);
            return rampColor(isTeamChart, norm, dark);
        });
        const borderColors = backgroundColors;

        if (instanceRef.value) {
            instanceRef.value.destroy();
        }

        const { tickColor, gridColor } = themeColors(dark);

        instanceRef.value = new Chart(canvasRef.value, {
            type: "bar",
            data: {
                labels,
                datasets: [
                    {
                        data,
                        backgroundColor: backgroundColors,
                        borderColor: borderColors,
                        borderWidth: 0,
                        borderRadius: 6,
                        borderSkipped: "bottom",
                        maxBarThickness: 64,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    tooltip: {
                        enabled: true,
                        ...tooltipStyle(dark),
                        callbacks: {
                            title: (items) => {
                                const percentile = items[0].label;
                                const suffix = percentile.includes(".")
                                    ? "th"
                                    : getOrdinalSuffix(percentile);
                                return `${percentile}${suffix} Percentile`;
                            },
                            label: (ctx) => `Elo: ${ctx.raw.toLocaleString()}`,
                        },
                    },
                    legend: { display: false },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: gridColor },
                        ticks: {
                            font: { size: 11 },
                            color: tickColor,
                            padding: 8,
                        },
                    },
                    x: {
                        grid: { display: false },
                        border: { color: gridColor },
                        ticks: {
                            font: { size: 11 },
                            maxRotation: 45,
                            minRotation: 0,
                            color: tickColor,
                            callback: function (value, index) {
                                const label = this.getLabelForValue(value);
                                if (labels.length > 20) {
                                    return index % 5 === 0 ? label : "";
                                }
                                return label;
                            },
                        },
                    },
                },
                animation: {
                    duration: 1000,
                    easing: "easeOutQuart",
                },
            },
        });
    };

    const getOrdinalSuffix = (num) => {
        const numInt = parseInt(num);
        const lastDigit = numInt % 10;
        const lastTwoDigits = numInt % 100;

        if (lastTwoDigits >= 11 && lastTwoDigits <= 13) {
            return "th";
        }

        switch (lastDigit) {
            case 1:
                return "st";
            case 2:
                return "nd";
            case 3:
                return "rd";
            default:
                return "th";
        }
    };

    return { renderRangeChart, renderPercentileChart };
}

const formatNumber = (num) => {
    return num >= 1000
        ? (num / 1000).toFixed(1).replace(/\.0$/, "") + "k"
        : num.toLocaleString();
};

// Single-hue ramps (light -> deep) so bar intensity tracks rating without a
// rainbow. Solo uses emerald, team uses sky, matching the legend dots in the UI.
const RAMPS = {
    solo: ["#a7f3d0", "#047857"], // emerald-200 -> emerald-700
    soloDark: ["#065f46", "#6ee7b7"], // emerald-800 -> emerald-300
    team: ["#bae6fd", "#0369a1"], // sky-200 -> sky-700
    teamDark: ["#075985", "#7dd3fc"], // sky-800 -> sky-300
};

const hexToRgb = (hex) => {
    const n = parseInt(hex.slice(1), 16);
    return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
};

const rampColor = (isTeamChart, t, dark) => {
    const key = `${isTeamChart ? "team" : "solo"}${dark ? "Dark" : ""}`;
    const [from, to] = RAMPS[key].map(hexToRgb);
    const mix = from.map((c, i) => Math.round(c + (to[i] - c) * t));
    return `rgb(${mix[0]}, ${mix[1]}, ${mix[2]})`;
};

const themeColors = (dark) => ({
    tickColor: dark ? "#9ca3af" : "#6b7280",
    gridColor: dark ? "rgba(255,255,255,0.06)" : "rgba(17,24,39,0.06)",
    labelColor: dark ? "#e5e7eb" : "#374151",
});

const tooltipStyle = (dark) => ({
    backgroundColor: dark ? "#030712" : "#ffffff",
    titleColor: dark ? "#f9fafb" : "#111827",
    bodyColor: dark ? "#d1d5db" : "#4b5563",
    borderColor: dark ? "#374151" : "#e5e7eb",
    borderWidth: 1,
    padding: 10,
    cornerRadius: 8,
    displayColors: false,
    titleFont: { size: 13, weight: "600" },
    bodyFont: { size: 12 },
});
