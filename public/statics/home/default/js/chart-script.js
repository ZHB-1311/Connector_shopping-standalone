function generateMonthlyData() {
    const baseValues = [120, 190, 150, 210, 180, 230, 250, 220, 240, 260, 280, 300];
    return baseValues.map(value => {
        // 添加一些随机波动
        const fluctuation = Math.floor(Math.random() * 30) - 15;
        return Math.max(100, value + fluctuation);
    });
}

function generateDailyData(days) {
    const data = [];
    let previous = 15;
    for (let i = 0; i < days; i++) {
        // 模拟日常波动，周末交易量较低
        const dayOfWeek = (new Date().getDay() - i + 7) % 7;
        const isWeekend = dayOfWeek === 0 || dayOfWeek === 6;

        let change = Math.floor(Math.random() * 8) - 3;
        if (isWeekend) change -= 5;

        previous = Math.max(5, previous + change);
        data.push(previous);
    }
    return data.reverse();
}

function generateCategoryData() {
    const categories = ['USB插座', 'TYPE-C', '开关', '端子', '卡座', '其他'];
    return categories.map(cat => Math.floor(Math.random() * 200) + 50);
}

// 1. 月度成交数据图表
const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
const monthlyData = generateMonthlyData();
const monthlyCount = monthlyData.map(value => Math.floor(value / 3));

new Chart(monthlyCtx, {
    type: 'bar',
    data: {
        labels: ['1月', '2月', '3月', '4月', '5月', '6月', '7月', '8月', '9月', '10月', '11月', '12月'],
        datasets: [{
            label: '询盘数（千次）',
            data: monthlyData,
            backgroundColor: 'rgba(54, 162, 235, 0.7)',
            borderColor: 'rgba(54, 162, 235, 1)',
            borderWidth: 1,
            borderRadius: 4
        }, {
            label: '成交数量 (千笔)',
            data: monthlyCount,
            backgroundColor: 'rgba(255, 159, 64, 0.7)',
            borderColor: 'rgba(255, 159, 64, 1)',
            borderWidth: 1,
            type: 'line',
            tension: 0.3,
            yAxisID: 'y1'
        }]
    },
    options: {
        responsive: true,
        plugins: {
            tooltip: {
                mode: 'index',
                intersect: false,
                callbacks: {
                    label: function(context) {
                        let label = context.dataset.label || '';
                        if (label) label += ': ';
                        if (context.datasetIndex === 0) {
                            label += context.raw + '  次';
                        } else {
                            label += context.raw + ' 笔';
                        }
                        return label;
                    }
                }
            },
            legend: {
                position: 'top',
            }
        },
        scales: {
            y: {
                beginAtZero: false,
                title: {
                    display: true,
                    text: '数量 (次)'
                }
            },
            y1: {
                beginAtZero: false,
                position: 'right',
                title: {
                    display: true,
                    text: '数量 (笔)'
                },
                grid: {
                    drawOnChartArea: false
                }
            }
        }
    }
});

// 2. 日度成交数据图表
const dailyCtx = document.getElementById('dailyChart').getContext('2d');
const days = 30;
const dailyDates = [];
for (let i = days - 1; i >= 0; i--) {
    const date = new Date();
    date.setDate(date.getDate() - i);
    dailyDates.push(date);
}

const dailyData = generateDailyData(days);

new Chart(dailyCtx, {
    type: 'line',
    data: {
        labels: dailyDates,
        datasets: [{
            label: '日成交数 (笔)',
            data: dailyData,
            backgroundColor: 'rgba(75, 192, 192, 0.2)',
            borderColor: 'rgba(75, 192, 192, 1)',
            borderWidth: 2,
            tension: 0.3,
            fill: true,
            pointBackgroundColor: 'rgba(75, 192, 192, 1)',
            pointRadius: 3,
            pointHoverRadius: 5
        }]
    },
    options: {
        responsive: true,
        plugins: {
            tooltip: {
                mode: 'index',
                intersect: false,
                callbacks: {
                    title: function(context) {
                        return context[0].label.replace(/T.*/, '');
                    },
                    label: function(context) {
                        return context.dataset.label + ': ' + context.raw + ' 次';
                    }
                }
            }
        },
        scales: {
            x: {
                type: 'time',
                time: {
                    unit: 'day',
                    displayFormats: {
                        day: 'MM/dd'
                    }
                },
                title: {
                    display: true,
                    text: '日期'
                }
            },
            y: {
                beginAtZero: false,
                title: {
                    display: true,
                    text: '数量 (次)'
                }
            }
        }
    }
});

// 3. 产品类别成交占比图表
const categoryCtx = document.getElementById('categoryChart').getContext('2d');
const categories = ['USB插座', 'TYPE-C', '开关', '端子', '卡座', '其他'];
const categoryData = generateCategoryData();
const backgroundColors = [
    'rgba(255, 99, 132, 0.7)',
    'rgba(54, 162, 235, 0.7)',
    'rgba(255, 206, 86, 0.7)',
    'rgba(75, 192, 192, 0.7)',
    'rgba(153, 102, 255, 0.7)',
    'rgba(255, 159, 64, 0.7)'
];

new Chart(categoryCtx, {
    type: 'doughnut',
    data: {
        labels: categories,
        datasets: [{
            data: categoryData,
            backgroundColor: backgroundColors,
            borderColor: backgroundColors.map(color => color.replace('0.7', '1')),
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'right',
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const label = context.label || '';
                        const value = context.raw;
                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                        const percentage = Math.round((value / total) * 100);
                        return `${label}: ${value} 万元 (${percentage}%)`;
                    }
                }
            }
        }
    }
});