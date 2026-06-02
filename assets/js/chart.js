/**
 * Chart.js Configuration
 * Market Vendor Management System
 */

document.addEventListener('DOMContentLoaded', function() {
    'use strict';

    if (typeof Chart === 'undefined' || !window.chartData) return;

    const data = window.chartData;
    const isDarkMode = window.matchMedia('(prefers-color-scheme: dark)').matches;
    const textColor = isDarkMode ? '#e0e0e0' : '#666';
    const gridColor = isDarkMode ? 'rgba(255,255,255,0.1)' : 'rgba(0,0,0,0.06)';

    Chart.defaults.font.family = "'Segoe UI', Tahoma, Geneva, Verdana, sans-serif";
    Chart.defaults.font.size = 11;

    // ===== Trends Chart (Bar + Line) =====
    const trendsCtx = document.getElementById('trendsChart')?.getContext('2d');
    if (trendsCtx && data.paymentTrends) {
        const months = data.paymentTrends.labels || [];
        const paymentData = data.paymentTrends.data || [];
        const vendorData = data.vendorTrends?.data || [];

        // Make labels align if vendor data has fewer months
        const alignedVendorData = months.map((m, i) => vendorData[i] || 0);

        new Chart(trendsCtx, {
            type: 'bar',
            data: {
                labels: months,
                datasets: [
                    {
                        label: 'Payments (RWF)',
                        data: paymentData,
                        backgroundColor: 'rgba(46, 125, 50, 0.7)',
                        borderColor: '#2E7D32',
                        borderWidth: 2,
                        borderRadius: 4,
                        order: 2,
                    },
                    {
                        label: 'New Vendors',
                        data: alignedVendorData,
                        type: 'line',
                        fill: false,
                        borderColor: '#FF9800',
                        backgroundColor: '#FF9800',
                        pointBackgroundColor: '#FF9800',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointRadius: 5,
                        pointHoverRadius: 7,
                        tension: 0.4,
                        borderWidth: 3,
                        order: 1,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index',
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            padding: 20,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            color: textColor,
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(33,33,33,0.9)',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        cornerRadius: 8,
                        padding: 10,
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: gridColor },
                        ticks: {
                            color: textColor,
                            callback: function(value) {
                                if (value >= 1000) return value.toLocaleString();
                                return value;
                            }
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: textColor }
                    }
                }
            }
        });
    }

    // ===== Stall Distribution Pie Chart =====
    const stallCtx = document.getElementById('stallPieChart')?.getContext('2d');
    if (stallCtx && data.stallDistribution) {
        const labels = data.stallDistribution.labels || [];
        const values = data.stallDistribution.data || [];
        const colors = labels.map(l => data.stallDistribution.colors?.[l] || '#ccc');

        new Chart(stallCtx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: values,
                    backgroundColor: colors,
                    borderColor: '#fff',
                    borderWidth: 3,
                    hoverOffset: 8,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '60%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 15,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            color: textColor,
                            font: { size: 11 }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(33,33,33,0.9)',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        cornerRadius: 8,
                        padding: 10,
                        callbacks: {
                            label: function(context) {
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const pct = total > 0 ? ((context.parsed / total) * 100).toFixed(1) : 0;
                                return context.label + ': ' + context.parsed + ' (' + pct + '%)';
                            }
                        }
                    }
                }
            }
        });
    }
});
