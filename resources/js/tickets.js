import '../css/tickets.css';
import { createApp } from 'vue';
import TicketsPage from './TicketsPage.vue';

const mountEl = document.getElementById('tickets-app');

if (mountEl) {
  let tiers = [];
  try {
    tiers = JSON.parse(mountEl.dataset.tiers || '[]');
  } catch (e) {
    console.error('Invalid tickets data', e);
    tiers = [];
  }

  createApp(TicketsPage, {
    tiers: Array.isArray(tiers) ? tiers : [],
    storageBase: mountEl.dataset.storageBase || '/storage/',
    buyUrl: mountEl.dataset.buyUrl || 'https://premier.ticketworld.com.ph/shows/show.aspx?sh=METTACIT26',
    visitUrl: mountEl.dataset.visitUrl || '/plan-your-visit',
    homeUrl: mountEl.dataset.homeUrl || '/',
    ticketingUrl: mountEl.dataset.ticketingUrl || '/ticketing',
    contactUrl: mountEl.dataset.contactUrl || '#',
  }).mount(mountEl);
}
