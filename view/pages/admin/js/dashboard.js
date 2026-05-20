document.addEventListener('DOMContentLoaded', function() {
    // === ZONE 1: Line Chart (Users Per Day) ===
    if (typeof usersPerDayData !== 'undefined' && usersPerDayData.length > 0) {
        const lineCtx = document.getElementById('usersPerDayChart');
        
        // Calcul des métriques résumées
        let totalRegistrations = 0;
        let maxDaily = 0;
        
        // Pour la tendance
        let sumRecent4 = 0;
        let sumOld3 = 0;

        const labels = [];
        const data = [];

        usersPerDayData.forEach((item, index) => {
            const count = parseInt(item.count);
            totalRegistrations += count;
            if (count > maxDaily) maxDaily = count;
            
            // Formatage de la date courte (ex: Lun, Mar)
            const dateObj = new Date(item.date);
            const shortDay = dateObj.toLocaleDateString('fr-FR', { weekday: 'short' });
            // Capitaliser la première lettre
            labels.push(shortDay.charAt(0).toUpperCase() + shortDay.slice(1));
            data.push(count);

            // Logique de tendance (les données sont chronologiques)
            // ex: index 0,1,2 (old 3) vs index 3,4,5,6 (recent 4)
            // Si la taille exacte est 7
            if (usersPerDayData.length === 7) {
                if (index < 3) sumOld3 += count;
                else sumRecent4 += count;
            }
        });

        // 1. Injection des métriques résumées
        const metricsContainer = document.getElementById('lineChartMetrics');
        if (metricsContainer) {
            metricsContainer.innerHTML = `
                <div class="metric-mini">
                    <div class="val">${totalRegistrations}</div>
                    <div class="lbl">Total inscriptions</div>
                </div>
                <div class="metric-mini">
                    <div class="val">${maxDaily}</div>
                    <div class="lbl">Pic quotidien</div>
                </div>
            `;
        }

        // 2. Calcul et affichage du badge de tendance
        const trendBadge = document.getElementById('trendBadge');
        if (trendBadge && usersPerDayData.length === 7) {
            trendBadge.style.display = 'inline-block';
            if (sumOld3 > 0) {
                const diff = sumRecent4 - sumOld3;
                const pct = Math.round((diff / sumOld3) * 100);
                if (pct >= 0) {
                    trendBadge.textContent = `+${pct}%`;
                    trendBadge.className = 'trend-badge trend-up';
                } else {
                    trendBadge.textContent = `${pct}%`;
                    trendBadge.className = 'trend-badge trend-down';
                }
            } else {
                if (sumRecent4 > 0) {
                    trendBadge.textContent = '+100%';
                    trendBadge.className = 'trend-badge trend-up';
                } else {
                    trendBadge.textContent = '0%';
                    trendBadge.className = 'trend-badge trend-up'; // Gris ou vert neutre
                }
            }
        }

        // 3. Rendu du Line Chart amélioré
        if (lineCtx) {
            new Chart(lineCtx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Inscriptions',
                        data: data,
                        borderColor: '#378ADD',
                        backgroundColor: 'rgba(55,138,221,0.10)',
                        borderWidth: 2,
                        pointRadius: 5,
                        pointBackgroundColor: '#378ADD',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        fill: true,
                        tension: 0.45
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return ` ${context.raw} nouvelles inscriptions`;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0,0,0,0.06)'
                            },
                            ticks: {
                                stepSize: 1
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        }
    }

    // === ZONE 2: Doughnut Chart (Users by Role) ===
    if (typeof usersByRoleData !== 'undefined' && usersByRoleData.length > 0) {
        const doughnutCtx = document.getElementById('usersByRoleChart');
        
        // Calcul du total
        const roleTotal = usersByRoleData.reduce((sum, r) => sum + parseInt(r.count), 0);
        const totalEl = document.getElementById('roleTotal');
        if (totalEl) totalEl.textContent = roleTotal;
        
        const roleColors = { student: '#378ADD', company: '#1D9E75', admin: '#D85A30' };
        const roleLabels = { student: 'Étudiants', company: 'Entreprises', admin: 'Admins' };
        const breakdown = document.getElementById('roleBreakdown');
        
        const doughnutLabels = [];
        const doughnutData = [];
        const doughnutBgColors = [];

        // Génération de la liste des rôles
        if (breakdown) {
            breakdown.innerHTML = '';
            usersByRoleData.forEach(r => {
                const count = parseInt(r.count);
                const pct = roleTotal > 0 ? Math.round((count / roleTotal) * 100) : 0;
                const color = roleColors[r.role] || '#888780';
                const label = roleLabels[r.role] || (r.role.charAt(0).toUpperCase() + r.role.slice(1));
                
                doughnutLabels.push(label);
                doughnutData.push(count);
                doughnutBgColors.push(color);

                breakdown.innerHTML += `
                    <div class="role-item">
                        <div class="role-meta">
                            <span class="role-name">${label}</span>
                            <span class="role-stat">${count} · ${pct}%</span>
                        </div>
                        <div class="role-bar-bg">
                            <div class="role-bar-fill" style="width:${pct}%; background:${color};"></div>
                        </div>
                    </div>
                `;
            });
        }

        // Rendu du Doughnut Chart amélioré
        if (doughnutCtx) {
            new Chart(doughnutCtx, {
                type: 'doughnut',
                data: {
                    labels: doughnutLabels,
                    datasets: [{
                        data: doughnutData,
                        backgroundColor: doughnutBgColors,
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '68%',
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const value = context.raw;
                                    const pct = roleTotal > 0 ? Math.round((value / roleTotal) * 100) : 0;
                                    return ` ${value} utilisateurs (${pct}%)`;
                                }
                            }
                        }
                    }
                }
            });
        }
    }
});
