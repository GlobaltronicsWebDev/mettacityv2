<template>
  <header class="w-full border-b border-slate-100 bg-white text-slate-900 font-sans antialiased">
    <div class="flex h-[78px] w-full items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
      <div class="flex min-w-0 items-center gap-6 lg:gap-10 xl:gap-12">
        <a
          :href="homeUrl"
          @click.prevent="go(homeUrl, 'Home')"
          class="flex shrink-0 select-none flex-col items-start focus:outline-none"
          aria-label="METTACITY - An Immersive Universe"
        >
          <span class="text-[25px] font-black italic leading-none tracking-tighter text-[#5822B5] sm:text-[29px]">
            METTACITY
          </span>
          <span class="mt-[3px] text-[10px] font-medium leading-none tracking-wide text-slate-500">
            An Immersive Universe
          </span>
        </a>

        <nav class="hidden items-center gap-6 lg:flex xl:gap-8" aria-label="Primary Navigation">
          <a
            v-for="item in navItems"
            :key="item.label"
            :href="item.href"
            @click="handleNavClick(item, $event)"
            :aria-current="activeNav === item.label ? 'page' : undefined"
            :class="[
              'relative whitespace-nowrap border-b-[1.5px] pb-[3px] text-[13.5px] font-semibold transition-colors',
              activeNav === item.label
                ? 'border-slate-900 text-slate-900'
                : 'border-transparent text-slate-800 hover:text-slate-950',
            ]"
          >
            {{ item.label }}
          </a>
        </nav>
      </div>

      <div class="ml-auto hidden shrink-0 items-center gap-4 md:flex lg:gap-5">
        <form @submit.prevent="submitSearch" class="relative flex w-56 items-center lg:w-72 xl:w-[330px]">
          <span class="pointer-events-none absolute left-3.5 text-slate-400">
            <svg class="h-[15px] w-[15px]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <circle cx="11" cy="11" r="7" />
              <path stroke-linecap="round" d="M20 20l-3.5-3.5" />
            </svg>
          </span>
          <input
            v-model="searchQuery"
            type="search"
            placeholder="Search attractions, tickets, passes..."
            aria-label="Search attractions, tickets, passes"
            class="h-[38px] w-full rounded-full border border-slate-200 bg-white pl-9 pr-4 text-[12.5px] text-slate-800 placeholder-slate-400 transition focus:border-slate-400 focus:outline-none"
          />
        </form>

        <button type="button" @click="onAccountClick" aria-label="Account" class="p-1 text-slate-800 transition-colors hover:text-slate-950 focus:outline-none">
          <svg class="h-[19px] w-[19px]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="12" cy="8" r="3.75" />
            <path stroke-linecap="round" d="M5.5 19.5c0-3.1 2.9-5 6.5-5s6.5 1.9 6.5 5" />
          </svg>
        </button>

        <button
          type="button"
          @click="onWishlistClick"
          aria-label="Wishlist"
          :class="['p-1 transition-colors focus:outline-none', wishlistActive ? 'text-[#5822B5]' : 'text-slate-800 hover:text-slate-950']"
        >
          <svg class="h-[19px] w-[19px]" :fill="wishlistActive ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 20l-1.35-1.22C5.6 14.25 2.5 11.4 2.5 7.85 2.5 5.05 4.7 2.85 7.5 2.85c1.56 0 3.06.72 4.05 1.86L12 5.25l.45-.54c.99-1.14 2.49-1.86 4.05-1.86 2.8 0 5 2.2 5 5 0 3.55-3.1 6.4-8.15 10.93L12 20z" />
          </svg>
        </button>

        <button type="button" @click="onCartClick" aria-label="Shopping Cart" class="relative p-1 text-slate-800 transition-colors hover:text-slate-950 focus:outline-none">
          <svg class="h-[19px] w-[19px]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4.5h2.2l2.1 10.2a1 1 0 00.98.8h8.64a1 1 0 00.97-.76L20.5 8.5H6.1" />
            <circle cx="9.5" cy="18.75" r="1.35" />
            <circle cx="17.25" cy="18.75" r="1.35" />
          </svg>
          <span v-if="cartCount > 0" class="absolute -right-1.5 -top-1 flex h-[16px] min-w-[16px] items-center justify-center rounded-full bg-[#FACC15] px-1 text-[10px] font-extrabold leading-none text-slate-900">
            {{ cartCount }}
          </span>
        </button>

        <button
          type="button"
          @click="go(planVisitUrl, 'Plan Your Visit')"
          class="inline-flex h-[38px] cursor-pointer items-center gap-2 whitespace-nowrap rounded-full border border-slate-800 bg-white px-[18px] text-[12.5px] font-semibold text-slate-900 transition-colors hover:bg-slate-900 hover:text-white"
        >
          <span>Plan Your Visit</span>
          <i class="fa-solid fa-arrow-right text-[12px]" aria-hidden="true"></i>
        </button>
      </div>

      <button
        type="button"
        @click="mobileOpen = !mobileOpen"
        aria-label="Toggle Menu"
        :aria-expanded="mobileOpen"
        class="rounded-lg p-2 text-slate-800 transition-colors hover:bg-slate-50 lg:hidden"
      >
        <svg v-if="!mobileOpen" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
        </svg>
        <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
        </svg>
      </button>
    </div>

    <div v-if="mobileOpen" class="space-y-3 border-t border-slate-100 bg-white px-4 py-4 sm:px-8 lg:hidden">
      <form @submit.prevent="submitSearch" class="relative flex items-center md:hidden">
        <span class="pointer-events-none absolute left-3.5 text-slate-400">
          <svg class="h-[15px] w-[15px]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <circle cx="11" cy="11" r="7" />
            <path stroke-linecap="round" d="M20 20l-3.5-3.5" />
          </svg>
        </span>
        <input
          v-model="searchQuery"
          type="search"
          placeholder="Search attractions, tickets, passes..."
          class="h-[38px] w-full rounded-full border border-slate-200 bg-white pl-9 pr-4 text-[12.5px] text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none"
        />
      </form>

      <div class="flex flex-col space-y-1">
        <a
          v-for="item in navItems"
          :key="item.label"
          :href="item.href"
          @click="handleNavClick(item, $event)"
          :class="[
            'rounded-lg px-3 py-2 text-[13.5px] font-semibold',
            activeNav === item.label ? 'bg-slate-50 text-slate-900 underline underline-offset-4' : 'text-slate-700 hover:bg-slate-50',
          ]"
        >
          {{ item.label }}
        </a>
      </div>

      <div class="flex items-center justify-between border-t border-slate-100 pt-3 md:hidden">
        <div class="flex items-center gap-4 text-xs font-semibold text-slate-800">
          <button type="button" @click="onAccountClick">Account</button>
          <button type="button" @click="onWishlistClick">Wishlist</button>
          <button type="button" @click="onCartClick" class="inline-flex items-center gap-1">
            <span>Cart</span>
            <span class="rounded-full bg-[#FACC15] px-1.5 py-0.5 text-[10px] font-extrabold text-slate-900">{{ cartCount }}</span>
          </button>
        </div>
        <button
          type="button"
          @click="go(planVisitUrl, 'Plan Your Visit')"
          class="inline-flex h-9 items-center gap-1.5 rounded-full border border-slate-800 bg-white px-4 text-xs font-semibold text-slate-900"
        >
          <span>Plan Your Visit</span>
          <i class="fa-solid fa-arrow-right text-[11px]" aria-hidden="true"></i>
        </button>
      </div>
    </div>
  </header>
</template>

<script>
export default {
  name: 'TicketsHeader',
  props: {
    homeUrl: { type: String, default: '/' },
    ticketingUrl: { type: String, default: '/ticketing' },
    planVisitUrl: { type: String, default: '/plan-your-visit' },
    contactUrl: { type: String, default: '#' },
  },
  data() {
    return {
      activeNav: 'Book Tickets',
      searchQuery: '',
      cartCount: 2,
      mobileOpen: false,
      wishlistActive: false,
    };
  },
  computed: {
    navItems() {
      return [
        { label: 'Home', href: this.homeUrl },
        { label: 'Attractions', href: this.homeUrl + '#attractions' },
        { label: 'Book Tickets', href: this.ticketingUrl },
        { label: 'Passes & Packages', href: this.ticketingUrl },
        { label: 'Merch', href: '#' },
        { label: 'Contact', href: this.contactUrl },
      ];
    },
  },
  methods: {
    handleNavClick(item, event) {
      if (item.label === 'Book Tickets') {
        event?.preventDefault?.();
        this.selectTicketMenu('Passes & Packages');
        return;
      }

      this.go(item.href, item.label);
    },
    selectTicketMenu(label) {
      this.activeNav = label;
      this.mobileOpen = false;
      window.dispatchEvent(new CustomEvent('tickets:select-menu', { detail: { label } }));
    },
    go(href, label) {
      this.activeNav = label;
      this.mobileOpen = false;
      if (!href || href === '#') return;
      if (href.startsWith('#')) {
        window.location.hash = href;
        return;
      }
      window.location.href = href;
    },
    submitSearch() {
      return this.searchQuery.trim();
    },
    onAccountClick() {
      this.activeNav = 'Home';
    },
    onWishlistClick() {
      this.wishlistActive = !this.wishlistActive;
    },
    onCartClick() {
      this.activeNav = 'Book Tickets';
    },
  },
};
</script>
