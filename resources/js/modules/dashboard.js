import ApexCharts from 'apexcharts/bar';
import 'apexcharts/features/legend';

export async function initDashboard(root) {
    let chart;
    const draw = () => {
        const target = root.querySelector('[data-billing-chart]');
        if (!target) return;
        const {labels, series} = JSON.parse(target.dataset.billingChart);
        const dark = document.documentElement.dataset.bsTheme === 'dark';
        chart = new ApexCharts(target, {
            chart: {type: 'bar', height: 260, toolbar: {show: false}, background: 'transparent', fontFamily: 'inherit', animations: {enabled: false}},
            theme: {mode: dark ? 'dark' : 'light'}, series, colors: ['#14896c', '#457dd3'],
            plotOptions: {bar: {borderRadius: 3, columnWidth: '55%'}}, dataLabels: {enabled: false},
            xaxis: {categories: labels}, yaxis: {labels: {formatter: n => new Intl.NumberFormat(document.documentElement.lang === 'bn' ? 'bn-BD' : 'en-IN', {notation: 'compact'}).format(n)}},
            tooltip: {y: {formatter: n => '৳ ' + n.toLocaleString(document.documentElement.lang === 'bn' ? 'bn-BD' : 'en-IN')}}
        });
        chart.render();
    };
    draw();
    new MutationObserver(() => chart?.updateOptions({theme:{mode:document.documentElement.dataset.bsTheme}}))
        .observe(document.documentElement, {attributes: true, attributeFilter: ['data-bs-theme']});
    if (!root.dataset.key) return;
    const {default: Pusher} = await import('pusher-js');
    const client = new Pusher(root.dataset.key, {
        cluster: 'mt1', wsHost: root.dataset.host, wsPort: Number(root.dataset.port), wssPort: Number(root.dataset.port),
        forceTLS: root.dataset.scheme === 'https', enabledTransports: ['ws','wss'], disableStats: true,
        channelAuthorization: {endpoint: root.dataset.auth, transport: 'ajax', headers: {'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content}}
    });
    let scheduled = false;
    let pending = false;
    const refresh = () => {
        pending = true;
        if (scheduled) return;
        scheduled = true;
        setTimeout(async () => {
            pending = false;
            try {
                const response = await fetch(root.dataset.url, {headers: {Accept: 'text/html'}, cache: 'no-store'});
                if (response.ok && !response.redirected) {
                    const html = await response.text();
                    chart?.destroy();
                    root.innerHTML = html;
                    draw();
                }
            } catch { /* Keep the last snapshot during a network interruption. */ }
            finally {
                scheduled = false;
                if (pending) refresh();
            }
        }, 350);
    };
    const channel = client.subscribe('private-office.dashboard');
    channel.bind('dashboard.changed',refresh);
    channel.bind('pusher:subscription_succeeded',refresh);
}
