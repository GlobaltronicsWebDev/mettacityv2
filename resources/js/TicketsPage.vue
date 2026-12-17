<template>
c  <div class="min-h-screen bg-white font-sans text-slate-900 antialiased">
    <TicketsHeader
      :home-url="homeUrl"
      :ticketing-url="ticketingUrl"
      :plan-visit-url="visitUrl"
      :contact-url="contactUrl"
    />

    <div class="sticky-grid">
      <img src="/assets/III_TICKETING/TITLE_BG.png" alt="Grid background" class="ticket-bg">
      <div class="grid-title fade-down">
        <img src="/assets/III_TICKETING/TITLE_TITLE1.png" alt="The Mettacity Zones" class="title-bg">
      </div>
    </div>

    <main class="page-content">
      <div class="container py-5">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[320px_minmax(0,1fr)] lg:gap-8 items-start">
          <aside class="rounded-[28px] border border-white/15 bg-black/85 p-5 shadow-[0_18px_40px_rgba(0,0,0,0.18)] lg:sticky lg:top-[140px]">
            <p class="mb-4 ml-2 text-[12px] font-bold uppercase tracking-[0.2em] text-white/80">Choose Your Ticket</p>
            <div class="flex flex-col gap-2.5" role="tablist" aria-label="Ticket menu">
              <button
                v-for="(item, index) in menuItems"
                :key="item.key"
                type="button"
                class="flex w-full items-center gap-3 rounded-2xl px-4 py-3.5 text-left font-bold tracking-wide transition duration-200"
                :class="index === selectedIndex
                  ? 'bg-[#ff4fa3] text-white shadow-[0_10px_24px_rgba(255,79,163,0.35)]'
                  : 'bg-transparent text-white hover:translate-x-1 hover:bg-white/10'"
                @click="selectTier(index)"
                :aria-selected="index === selectedIndex"
                role="tab"
              >
                <span
                  class="h-2.5 w-2.5 flex-none rounded-full transition"
                  :class="index === selectedIndex ? 'bg-white shadow-[0_0_0_4px_rgba(255,255,255,0.2)]' : 'bg-[#5fd3c6] shadow-[0_0_0_4px_rgba(95,211,198,0.15)]'"
                ></span>
                <span class="text-[15px] leading-tight">{{ item.label }}</span>
              </button>
            </div>
          </aside>

          <section class="min-w-0">
            <div v-if="selectedTier" class="grid grid-cols-1 items-center gap-6 rounded-[28px] bg-white/90 p-4 shadow-[0_18px_45px_rgba(0,0,0,0.12)] backdrop-blur-sm md:p-6 xl:grid-cols-[minmax(0,1.1fr)_minmax(260px,0.9fr)]">
              <div class="min-w-0">
                <a :href="ticketLink(selectedTier)" target="_blank" rel="noopener noreferrer" class="block">
                  <img :src="selectedTier.image" :alt="selectedTier.name" class="block max-h-[560px] w-full rounded-[18px] bg-white object-contain">
                </a>
              </div>
              <div>
                <p class="mb-2 text-[12px] font-extrabold uppercase tracking-[0.2em] text-[#ff4fa3]">Mettacity Ticket</p>
                <h2 class="m-0 text-3xl font-extrabold leading-[1.05] text-[#111] md:text-5xl">{{ selectedTier.name }}</h2>
                <p v-if="selectedTier.description" class="mt-4 text-[15px] leading-7 text-[#444]">{{ selectedTier.description }}</p>
                <p v-if="formatPrice(selectedTier.price)" class="mt-5 text-2xl font-extrabold text-[#111]">{{ formatPrice(selectedTier.price) }}</p>
                <a
                  :href="ticketLink(selectedTier)"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="mt-6 inline-flex min-w-[180px] items-center justify-center rounded-full bg-[#111] px-6 py-3.5 font-bold text-white no-underline transition duration-200 hover:-translate-y-0.5 hover:bg-[#ff4fa3] hover:text-white"
                >
                  Buy Ticket
                </a>
              </div>
            </div>

            <div v-else class="rounded-[24px] bg-white/85 px-6 py-12 text-center shadow-[0_18px_45px_rgba(0,0,0,0.1)]">
              <p class="m-0 text-2xl font-extrabold text-[#222]">No ticket tiers available at the moment.</p>
              <p class="mt-2.5 mb-0 text-[#666]">Please check back soon for updates.</p>
            </div>

            <div v-if="normalizedTiers.length" class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-4">
              <button
                v-for="(tier, index) in normalizedTiers"
                :key="tier.id"
                type="button"
                class="rounded-[18px] border-2 bg-white/80 p-3 text-center shadow-[0_8px_18px_rgba(0,0,0,0.08)] transition duration-200 hover:-translate-y-1"
                :class="index === selectedIndex ? 'border-[#ff4fa3] shadow-[0_12px_24px_rgba(255,79,163,0.2)]' : 'border-transparent'"
                @click="selectTier(index)"
                :aria-label="'Select ' + tier.name"
              >
                <img :src="tier.image" :alt="tier.name" class="block aspect-square w-full rounded-[10px] bg-white object-contain">
                <span class="mt-2.5 block text-[13px] font-bold leading-snug text-[#222]">{{ tier.name }}</span>
              </button>
            </div>
          </section>
        </div>
      </div>
    </main>
  </div>
</template>

<script>
import TicketsHeader from './TicketsHeader.vue';

export default {
  name: 'TicketsPage',
  components: { TicketsHeader },
  props: {
    tiers: { type: Array, default: () => [] },
    storageBase: { type: String, default: '/storage/' },
    buyUrl: { type: String, default: 'https://premier.ticketworld.com.ph/shows/show.aspx?sh=METTACIT26' },
    visitUrl: { type: String, default: '/plan-your-visit' },
    homeUrl: { type: String, default: '/' },
    ticketingUrl: { type: String, default: '/ticketing' },
    contactUrl: { type: String, default: '#' },
  },
  data() {
    return {
      selectedIndex: 0,
    };
  },
  mounted() {
    this._onTicketsMenuSelect = (event) => {
      const label = event?.detail?.label;
      if (!label) return;
      const index = this.menuItems.findIndex((item) => item.label.toLowerCase() === String(label).toLowerCase());
      if (index >= 0) this.selectedIndex = index;
    };
    window.addEventListener('tickets:select-menu', this._onTicketsMenuSelect);
  },
  beforeUnmount() {
    if (this._onTicketsMenuSelect) {
      window.removeEventListener('tickets:select-menu', this._onTicketsMenuSelect);
    }
  },
  computed: {
    normalizedTiers() {
      const base = String(this.storageBase || '/storage/').replace(/\/$/, '');
      return (Array.isArray(this.tiers) ? this.tiers : []).map((tier, index) => ({
        id: tier.id ?? index,
        name: tier.name || `Ticket ${index + 1}`,
        description: tier.description || '',
        price: tier.price ?? null,
        image: tier.image ? `${base}/${String(tier.image).replace(/^\//, '')}` : '',
        url: tier.url || '',
      }));
    },
    menuItems() {
      if (this.normalizedTiers.length) {
        return this.normalizedTiers.map((t) => ({ key: t.id, label: t.name }));
      }
      return [
        { key: 'general', label: 'General Admission' },
        { key: 'vip', label: 'VIP Pass' },
        { key: 'group', label: 'Group Bundle' },
      ];
    },
    selectedTier() {
      return this.normalizedTiers[this.selectedIndex] || null;
    },
  },
  methods: {
    selectTier(index) {
      this.selectedIndex = index;
    },
    formatPrice(price) {
      if (price === null || price === undefined || price === '') return '';
      const num = Number(price);
      if (Number.isNaN(num)) return String(price);
      return `PHP ${num.toLocaleString('en-PH', { minimumFractionDigits: 0, maximumFractionDigits: 2 })}`;
    },
    ticketLink(tier) {
      return tier?.url || this.buyUrl;
    },
  },
};
</script>
