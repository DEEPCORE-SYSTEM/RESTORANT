@extends('layouts.app')

@section('title')
    @lang('dashboard.title')
@endsection

@section('content')
    {{-- Page header --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">@lang('dashboard.title')</h1>
            <p class="page-subtitle" id="dashboardDate"></p>
        </div>
        <button class="btn btn-secondary btn-sm" onclick="loadDashboardMetrics()">
            <i class="fas fa-sync-alt mr-1"></i> @lang('common.refresh')
        </button>
    </div>

    {{-- KPIs — Primary row --}}
    <div class="row mb-3">
        <div class="col-xl-3 col-lg-6 col-md-6 col-sm-6 col-12 mb-3">
            <div class="stat-card stat-card--primary">
                <div class="stat-card-top">
                    <div class="stat-card-icon"><i class="fas fa-fire-alt"></i></div>
                </div>
                <div class="stat-card-value total_sell"><i class="fas fa-spinner fa-spin text-muted"></i></div>
                <div class="stat-card-label">@lang('dashboard.total_sales')</div>
            </div>
        </div>
        <div class="col-xl-3 col-lg-6 col-md-6 col-sm-6 col-12 mb-3">
            <div class="stat-card stat-card--success">
                <div class="stat-card-top">
                    <div class="stat-card-icon"><i class="fas fa-chart-line"></i></div>
                </div>
                <div class="stat-card-value" id="growthMetric"><i class="fas fa-spinner fa-spin text-muted"></i></div>
                <div class="stat-card-label">@lang('dashboard.sales_growth')</div>
            </div>
        </div>
        <div class="col-xl-3 col-lg-6 col-md-6 col-sm-6 col-12 mb-3">
            <div class="stat-card stat-card--danger">
                <div class="stat-card-top">
                    <div class="stat-card-icon"><i class="fas fa-minus-circle"></i></div>
                </div>
                <div class="stat-card-value total_expense"><i class="fas fa-spinner fa-spin text-muted"></i></div>
                <div class="stat-card-label">@lang('dashboard.total_expenses')</div>
            </div>
        </div>
        <div class="col-xl-3 col-lg-6 col-md-6 col-sm-6 col-12 mb-3">
            <div class="stat-card stat-card--warning">
                <div class="stat-card-top">
                    <div class="stat-card-icon"><i class="fas fa-hand-holding-usd"></i></div>
                </div>
                <div class="stat-card-value purchase_due"><i class="fas fa-spinner fa-spin text-muted"></i></div>
                <div class="stat-card-label">@lang('dashboard.purchases_due')</div>
            </div>
        </div>
    </div>

    {{-- KPIs — Secondary row --}}
    <div class="row mb-4">
        <div class="col-xl-3 col-lg-6 col-md-6 col-sm-6 col-12 mb-3">
            <div class="stat-card stat-card--primary">
                <div class="stat-card-top">
                    <div class="stat-card-icon"><i class="fas fa-cash-register"></i></div>
                </div>
                <div class="stat-card-value total_purchase"><i class="fas fa-spinner fa-spin text-muted"></i></div>
                <div class="stat-card-label">@lang('dashboard.total_purchases')</div>
            </div>
        </div>
        <div class="col-xl-3 col-lg-6 col-md-6 col-sm-6 col-12 mb-3">
            <div class="stat-card stat-card--purple">
                <div class="stat-card-top">
                    <div class="stat-card-icon"><i class="fas fa-percentage"></i></div>
                </div>
                <div class="stat-card-value" id="marginMetric"><i class="fas fa-spinner fa-spin text-muted"></i></div>
                <div class="stat-card-label">@lang('dashboard.average_margin')</div>
            </div>
        </div>
        <div class="col-xl-3 col-lg-6 col-md-6 col-sm-6 col-12 mb-3">
            <div class="stat-card stat-card--info">
                <div class="stat-card-top">
                    <div class="stat-card-icon"><i class="fas fa-users"></i></div>
                </div>
                <div class="stat-card-value" id="customersMetric"><i class="fas fa-spinner fa-spin text-muted"></i></div>
                <div class="stat-card-label">@lang('dashboard.active_customers')</div>
            </div>
        </div>
        <div class="col-xl-3 col-lg-6 col-md-6 col-sm-6 col-12 mb-3">
            <div class="stat-card stat-card--teal">
                <div class="stat-card-top">
                    <div class="stat-card-icon"><i class="fas fa-boxes"></i></div>
                </div>
                <div class="stat-card-value" id="productsMetric"><i class="fas fa-spinner fa-spin text-muted"></i></div>
                <div class="stat-card-label">@lang('dashboard.products_sold')</div>
            </div>
        </div>
    </div>

    {{-- Invoice due — solo si hay valor --}}
    <div class="row mb-4 d-none" id="invoiceDueRow">
        <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12">
            <div class="stat-card stat-card--danger">
                <div class="stat-card-top">
                    <div class="stat-card-icon"><i class="fas fa-file-invoice-dollar"></i></div>
                </div>
                <div class="stat-card-value invoice_due"><i class="fas fa-spinner fa-spin text-muted"></i></div>
                <div class="stat-card-label">@lang('dashboard.invoices_due')</div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-4 col-md-6">
            <div class="card card-outline card-danger shadow-sm h-100">
                <div class="card-header">
                    <h6 class="mb-0">@lang('dashboard.sales_by_day')</h6>
                </div>
                <div class="card-body">
                    <div id="sale-chart1" class="chart-sm"></div>
                </div>
                <div class="card-footer text-center">
                    <div class="row">
                        <div class="col-6">
                            <h4 id="sales6DaysTotal"><i class="fas fa-spinner fa-spin"></i></h4>
                            <p class="text-muted small">@lang('dashboard.last_6days_sales')</p>
                        </div>
                        <div class="col-6">
                            <h4 id="todaySalesAmount"><i class="fas fa-spinner fa-spin"></i></h4>
                            <p class="text-muted small">@lang('dashboard.today_sales')</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6">
            <div class="card card-outline card-teal shadow-sm h-100">
                <div class="card-header">
                    <h6 class="mb-0">@lang('dashboard.orders_by_month')</h6>
                </div>
                <div class="card-body">
                    <div id="order-chart1" class="chart-sm"></div>
                </div>
                <div class="card-footer text-center">
                    <div class="row">
                        <div class="col-6">
                            <h4 id="monthlyOrders"><i class="fas fa-spinner fa-spin"></i></h4>
                            <p class="text-muted small">@lang('dashboard.monthly_orders')</p>
                        </div>
                        <div class="col-6">
                            <h4 id="todayOrders"><i class="fas fa-spinner fa-spin"></i></h4>
                            <p class="text-muted small">@lang('dashboard.today_orders')</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6">
            <div class="card card-outline card-success shadow-sm h-100">
                <div class="card-header">
                    <h6 class="mb-0">@lang('dashboard.top_products')</h6>
                </div>
                <div class="card-body">
                    <div id="product-chart1" class="chart-sm"></div>
                </div>
                <div class="card-footer text-center">
                    <div class="row">
                        <div class="col-4">
                            <h4 id="topProduct1"><i class="fas fa-spinner fa-spin"></i></h4>
                            <p class="text-muted small" id="topProduct1Name">-</p>
                        </div>
                        <div class="col-4">
                            <h4 id="topProduct2"><i class="fas fa-spinner fa-spin"></i></h4>
                            <p class="text-muted small" id="topProduct2Name">-</p>
                        </div>
                        <div class="col-4">
                            <h4 id="topProduct3"><i class="fas fa-spinner fa-spin"></i></h4>
                            <p class="text-muted small" id="topProduct3Name">-</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-chart-line mr-2 text-success"></i>@lang('dashboard.annual_sales')</h5>
        </div>
        <div class="card-body">
            <div id="sales-chart" class="chart-lg"></div>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-shopping-basket mr-2 text-primary"></i>@lang('dashboard.annual_purchases')</h5>
        </div>
        <div class="card-body">
            <div id="purchases-chart" class="chart-lg"></div>
        </div>
    </div>

    <div class="card shadow-sm mt-4">
        <div class="card-header bg-light">
            <h5 class="mb-0"><i class="fas fa-list-ul mr-2"></i>@lang('dashboard.sales_orders')</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover" id="ordersTable">
                    <thead class="thead-light">
                        <tr>
                            <th>@lang('common.date')</th>
                            <th>@lang('dashboard.order_number')</th>
                            <th>@lang('dashboard.customer_name')</th>
                            <th>@lang('dashboard.contact_number')</th>
                            <th>@lang('common.location')</th>
                            <th>@lang('common.status')</th>
                            <th>@lang('common.total')</th>
                            <th>@lang('dashboard.added_by')</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="8" class="text-center text-muted">
                                <i class="fas fa-spinner fa-spin"></i> @lang('common.loading_data')
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mt-4">
        <div class="card-header bg-light">
            <h5 class="mb-0">
                <i class="fas fa-exclamation-triangle text-warning mr-2"></i>@lang('dashboard.low_stock_products')
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover" id="stockTable">
                    <thead class="thead-light">
                        <tr>
                            <th>@lang('productos.name')</th>
                            <th>@lang('common.location')</th>
                            <th>@lang('productos.stock')</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="3" class="text-center text-muted">
                                <i class="fas fa-spinner fa-spin"></i> @lang('common.loading_data')
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection


@push('scripts')
    <script src="{{ asset('vendor/apexcharts/apexcharts.min.js') }}"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Show current date in header
            const dateEl = document.getElementById('dashboardDate');
            if (dateEl) {
                dateEl.textContent = new Date().toLocaleDateString(document.documentElement.lang || 'es', {
                    weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
                });
            }

            let saleChart, orderChart, productChart, salesChart, purchasesChart;

            const CURRENCY_SYMBOL = 'S/. ';
            const MONTHS = [
                @json(__('caja.month_january')),
                @json(__('caja.month_february')),
                @json(__('caja.month_march')),
                @json(__('caja.month_april')),
                @json(__('caja.month_may')),
                @json(__('caja.month_june')),
                @json(__('caja.month_july')),
                @json(__('caja.month_august')),
                @json(__('caja.month_september')),
                @json(__('caja.month_october')),
                @json(__('caja.month_november')),
                @json(__('caja.month_december'))
            ];

            // Traducciones para JavaScript
                const translations = {
                total_sales: @json(__('dashboard.total_sales')),
                today_orders: @json(__('dashboard.today_orders')),
                top_products: @json(__('dashboard.top_products')),
                products_sold: @json(__('dashboard.products_sold')),
                total_purchases: @json(__('dashboard.total_purchases')),
                loading_data: @json(__('common.loading_data')),
                no_low_stock_products: @json(__('dashboard.no_low_stock_products')),
                no_orders_available: @json(__('dashboard.no_orders_available')),
                units: @json(__('common.units')),
                no_data: @json(__('common.no_data')),
                monthly_orders: @json(__('dashboard.monthly_orders')),
                    orders: @json(__('dashboard.orders')),
                    not_available: @json(__('common.not_available'))
            };

            function formatCurrency(amount) {
                const num = parseFloat(amount) || 0;
                return CURRENCY_SYMBOL + num
                    .toFixed(2)
                    .replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            }

            function formatNumber(amount) {
                const num = parseFloat(amount) || 0;
                return num.toLocaleString();
            }

            saleChart = new ApexCharts(document.querySelector("#sale-chart1"), {
                series: [{
                    name: translations.total_sales,
                    data: Array(6).fill(0)
                }],
                chart: {
                    type: "area",
                    height: 220,
                    toolbar: {
                        show: false
                    },
                    sparkline: {
                        enabled: true
                    }
                },
                stroke: {
                    width: 3,
                    curve: "smooth"
                },
                fill: {
                    type: "gradient",
                    gradient: {
                        shadeIntensity: 1,
                        opacityFrom: 0.6,
                        opacityTo: 0
                    }
                },
                colors: ["#dc3545"],
                grid: {
                    show: false
                },
                xaxis: {
                    labels: {
                        show: false
                    }
                },
                yaxis: {
                    labels: {
                        show: false
                    }
                },
                tooltip: {
                    y: {
                        formatter: function(val) {
                            return CURRENCY_SYMBOL + formatNumber(val);
                        }
                    }
                }
            });
            saleChart.render();

            orderChart = new ApexCharts(document.querySelector("#order-chart1"), {
                series: [{
                    name: translations.monthly_orders,
                    data: Array(6).fill(0)
                }],
                chart: {
                    type: "bar",
                    height: 220,
                    toolbar: {
                        show: false
                    }
                },
                stroke: {
                    width: 2
                },
                colors: ["#20c997"],
                plotOptions: {
                    bar: {
                        borderRadius: 4,
                        columnWidth: "60%"
                    }
                },
                grid: {
                    show: false
                },
                xaxis: {
                    labels: {
                        show: true,
                        rotate: -45,
                        style: {
                            fontSize: '10px'
                        }
                    },
                    categories: []
                },
                yaxis: {
                    labels: {
                        show: true,
                        style: {
                            fontSize: '10px'
                        }
                    }
                },
                tooltip: {
                    y: {
                        formatter: function(val) {
                            return formatNumber(val) + ' ' + translations.orders;
                        }
                    }
                },
                dataLabels: {
                    enabled: true,
                    formatter: function(val) {
                        return val;
                    },
                    style: {
                        fontSize: '10px'
                    }
                }
            });
            orderChart.render();

            productChart = new ApexCharts(document.querySelector("#product-chart1"), {
                series: [0, 0, 0],
                chart: {
                    type: "donut",
                    height: 220
                },
                labels: [translations.top_products + ' 1', translations.top_products + ' 2', translations
                    .top_products + ' 3'
                ],
                colors: ["#28a745", "#007bff", "#17a2b8"],
                plotOptions: {
                    pie: {
                        donut: {
                            size: "72%",
                            labels: {
                                show: true,
                                total: {
                                    show: true,
                                    label: translations.products_sold,
                                    formatter: () => "0"
                                }
                            }
                        }
                    }
                },
                dataLabels: {
                    enabled: false
                },
                legend: {
                    show: false
                },
                tooltip: {
                    y: {
                        formatter: function(val) {
                            return formatNumber(val) + ' ' + translations.units;
                        }
                    }
                }
            });
            productChart.render();

            salesChart = new ApexCharts(document.querySelector("#sales-chart"), {
                series: [{
                    name: translations.total_sales,
                    data: Array(12).fill(0)
                }],
                chart: {
                    type: "bar",
                    height: 400,
                    toolbar: {
                        show: false
                    }
                },
                colors: ["#28a745"],
                plotOptions: {
                    bar: {
                        borderRadius: 6,
                        columnWidth: "45%"
                    }
                },
                xaxis: {
                    categories: MONTHS
                },
                yaxis: {
                    labels: {
                        formatter: val => CURRENCY_SYMBOL + formatNumber(val)
                    }
                },
                tooltip: {
                    y: {
                        formatter: function(val) {
                            return CURRENCY_SYMBOL + formatNumber(val);
                        }
                    }
                },
                dataLabels: {
                    enabled: true,
                    formatter: function(val) {
                        return CURRENCY_SYMBOL + formatNumber(val);
                    },
                    offsetY: -20,
                    style: {
                        fontSize: '12px',
                        colors: ["#304758"]
                    }
                }
            });
            salesChart.render();

            purchasesChart = new ApexCharts(document.querySelector("#purchases-chart"), {
                series: [{
                    name: translations.total_purchases,
                    data: Array(12).fill(0)
                }],
                chart: {
                    type: "bar",
                    height: 400,
                    toolbar: {
                        show: false
                    }
                },
                colors: ["#007bff"],
                plotOptions: {
                    bar: {
                        borderRadius: 6,
                        columnWidth: "45%"
                    }
                },
                xaxis: {
                    categories: MONTHS
                },
                yaxis: {
                    labels: {
                        formatter: val => CURRENCY_SYMBOL + formatNumber(val)
                    }
                },
                tooltip: {
                    y: {
                        formatter: function(val) {
                            return CURRENCY_SYMBOL + formatNumber(val);
                        }
                    }
                },
                dataLabels: {
                    enabled: true,
                    formatter: function(val) {
                        return CURRENCY_SYMBOL + formatNumber(val);
                    },
                    offsetY: -20,
                    style: {
                        fontSize: '12px',
                        colors: ["#304758"]
                    }
                }
            });
            purchasesChart.render();

            // --- Función de Carga de Datos (Foco en el manejo de errores) ---

            window.loadDashboardMetrics = function loadDashboardMetrics() {
                const initialValue = `<i class="fas fa-spinner fa-spin"></i>`;

                // Mostrar spinners
                $('.total_purchase, .total_sell, .purchase_due, .invoice_due, .total_expense').html(initialValue);
                $('#customersMetric, #productsMetric, #growthMetric, #marginMetric').html(initialValue);
                $('#sales6DaysTotal, #todaySalesAmount, #monthlyOrders, #todayOrders').html(initialValue);
                $('#topProduct1, #topProduct2, #topProduct3').html(initialValue);
                $('#topProduct1Name, #topProduct2Name, #topProduct3Name').text('-');

                $('#stockTable tbody').html(
                    `<tr><td colspan="3" class="text-center text-muted">${initialValue} ${translations.loading_data}</td></tr>`
                );
                $('#ordersTable tbody').html(
                    `<tr><td colspan="8" class="text-center text-muted">${initialValue} ${translations.loading_data}</td></tr>`
                );


                axios.get('{{ route('dashboard.load-data') }}')
                    .then(function(response) {
                        // ❌ PUNTO CLAVE 1: Validar la estructura de la respuesta de Laravel
                        if (!response.data || !response.data.success || !response.data.data) {
                            console.error(@json(__('caja.api_response_error')), response.data);
                            alert(@json(__('caja.could_not_load_data')));
                            return;
                        }

                        const data = response.data.data;

                        const {
                            total_purchases = 0, total_sales = 0, purchase_due = 0, invoice_due = 0,
                                total_expense = 0,
                                total_customers = 0, total_products = 0, sales_growth = 0, average_margin = 0,
                                total_revenue = 0, today_sales_amount = 0, today_sales_count = 0,
                                monthly_orders = 0, today_orders = 0,
                                sales_chart_data = [], sales_chart_labels = MONTHS.slice(0, 6),
                                orders_chart_data = [], orders_chart_labels = [],
                                sales_6days_total = 0,
                                top_products = [], yearly_sales_data = Array(12).fill(0),
                                yearly_purchases_data = Array(12).fill(0),
                                low_stock_products = [], recent_orders = []
                        } = data;

                        // Actualizar Métricas
                        $('.total_purchase').text(formatCurrency(total_purchases));
                        $('.total_sell').text(formatCurrency(total_sales));
                        $('.purchase_due').text(formatCurrency(purchase_due));
                        $('.invoice_due').text(formatCurrency(invoice_due));
                        if (parseFloat(invoice_due) > 0) {
                            document.getElementById('invoiceDueRow').classList.remove('d-none');
                        }
                        $('.total_expense').text(formatCurrency(total_expense));

                        $('#customersMetric').text(formatNumber(total_customers));
                        $('#productsMetric').text(formatNumber(total_products));
                        $('#growthMetric').text((sales_growth >= 0 ? '+' : '') + formatNumber(sales_growth) +
                            '%');
                        $('#marginMetric').text(formatNumber(average_margin) + '%');

                        $('#sales6DaysTotal').text(formatCurrency(sales_6days_total));
                        $('#todaySalesAmount').text(formatCurrency(today_sales_amount));
                        $('#monthlyOrders').text(formatNumber(monthly_orders));
                        $('#todayOrders').text(formatNumber(today_orders));

                        // Actualizar Gráficos
                        saleChart.updateOptions({
                            xaxis: {
                                categories: sales_chart_labels
                            }
                        });
                        saleChart.updateSeries([{
                            name: translations.total_sales,
                            data: sales_chart_data
                        }]);

                        if (orders_chart_labels && orders_chart_labels.length > 0) {
                            orderChart.updateOptions({
                                xaxis: {
                                    categories: orders_chart_labels
                                }
                            });
                        }
                        orderChart.updateSeries([{
                            name: translations.monthly_orders,
                            data: orders_chart_data
                        }]);

                        if (top_products.length > 0) {
                            const names = top_products.map(p => p.nombre || translations.not_available);
                            const values = top_products.map(p => p.total_vendido || 0);
                            const totalVendido = values.reduce((a, b) => a + b, 0);

                            productChart.updateOptions({
                                labels: names.slice(0, 3),
                                plotOptions: {
                                    pie: {
                                        donut: {
                                            labels: {
                                                total: {
                                                    formatter: () => formatNumber(totalVendido)
                                                }
                                            }
                                        }
                                    }
                                }
                            });
                            productChart.updateSeries(values.slice(0, 3));

                            for (let i = 0; i < 3; i++) {
                                if (top_products[i]) {
                                    $(`#topProduct${i+1}`).text(formatNumber(top_products[i].total_vendido ||
                                        0));
                                    $(`#topProduct${i+1}Name`).text(top_products[i].nombre || '-');
                                } else {
                                    $(`#topProduct${i+1}`).text('-');
                                    $(`#topProduct${i+1}Name`).text(translations.no_data);
                                }
                            }
                        } else {
                            $('#topProduct1, #topProduct2, #topProduct3').text('0');
                            $('#topProduct1Name, #topProduct2Name, #topProduct3Name').text(translations
                                .no_data);
                        }

                        const maxSales = Math.max(...yearly_sales_data, 0) * 1.2 || 1000;
                        salesChart.updateOptions({
                            yaxis: {
                                max: maxSales
                            }
                        });
                        salesChart.updateSeries([{
                            name: translations.total_sales,
                            data: yearly_sales_data
                        }]);

                        const maxPurchases = Math.max(...yearly_purchases_data, 0) * 1.2 || 1000;
                        purchasesChart.updateOptions({
                            yaxis: {
                                max: maxPurchases
                            }
                        });
                        purchasesChart.updateSeries([{
                            name: translations.total_purchases,
                            data: yearly_purchases_data
                        }]);

                        // Actualizar Tablas
                        const stockTableBody = $('#stockTable tbody');
                        if (low_stock_products.length > 0) {
                            let stockTableHtml = low_stock_products.map(product => `
                                <tr>
                                    <td>${product.name || translations.not_available}</td>
                                    <td>${product.location_id || translations.not_available}</td>
                                    <td>${product.qty_available || 0}</td>
                                </tr>
                            `).join('');
                            stockTableBody.html(stockTableHtml);
                        } else {
                            stockTableBody.html(
                                `<tr><td colspan="3" class="text-center text-muted">${translations.no_low_stock_products}</td></tr>`
                            );
                        }

                        const ordersTableBody = $('#ordersTable tbody');
                        if (recent_orders.length > 0) {
                            let ordersTableHtml = recent_orders.map(order => `
                                <tr>
                                    <td>${order.fecha || '-'}</td>
                                    <td>#${order.id || '-'}</td>
                                    <td>${order.cliente || '-'}</td>
                                    <td>${order.contacto || '-'}</td>
                                    <td>${order.ubicacion || '-'}</td>
                                    <td><span class="badge badge-success">${order.estado || '-'}</span></td>
                                    <td><strong>${formatCurrency(order.total)}</strong></td>
                                    <td>${order.mesero || '-'}</td>
                                </tr>
                            `).join('');
                            ordersTableBody.html(ordersTableHtml);
                        } else {
                            ordersTableBody.html(
                                `<tr><td colspan="8" class="text-center text-muted">${translations.no_orders_available}</td></tr>`
                            );
                        }

                    })
                    .catch(function(error) {
                        // ❌ PUNTO CLAVE 2: Manejo de error de red o de servidor
                        console.error(@json(__('caja.error_loading_metrics')), error);
                        alert(@json(__('common.server_connection_error', ['route' => route('dashboard.load-data')])));

                        // Establecer valores de error
                        $('.total_purchase, .total_sell, .purchase_due, .invoice_due, .total_expense').text(
                            formatCurrency(0));
                        $('#customersMetric, #productsMetric, #growthMetric, #marginMetric').text(
                            @json(__('caja.error_label')));
                        $('#stockTable tbody').html(
                            '<tr><td colspan="3" class="text-center text-danger">' +
                            @json(__('caja.error_loading_api')) + '</td></tr>'
                        );
                        $('#ordersTable tbody').html(
                            '<tr><td colspan="8" class="text-center text-danger">' +
                            @json(__('caja.error_loading_api')) + '</td></tr>'
                        );
                    });
            }

            loadDashboardMetrics();
            setInterval(loadDashboardMetrics, 300000);

            let dashboardSyncTimer = null;
            window.addEventListener('app:realtime', function(customEvent) {
                const evento = customEvent.detail?.evento;
                if (!evento) return;

                if (['comanda_generada', 'pago_completado', 'pago_parcial', 'gasto_actualizado', 'pedido_cancelado', 'caja_abierta', 'caja_cerrada'].includes(evento.tipo)) {
                    clearTimeout(dashboardSyncTimer);
                    dashboardSyncTimer = setTimeout(() => {
                        if (!document.hidden) {
                            loadDashboardMetrics();
                        }
                    }, 1200);
                }
            });
        });
    </script>
@endpush
