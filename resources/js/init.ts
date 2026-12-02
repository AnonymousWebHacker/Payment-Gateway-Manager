import DashboardPage from './pages/DashboardPage.vue'

window.InvoiceShelf.booting((_app, _router, extensions) => {
  extensions.registerPage({
    id: 'dashboard',
    module: 'payment-gateway-manager',
    path: 'dashboard',
    component: DashboardPage,
    meta: { title: 'Payment Gateway Manager' },
  })
})
