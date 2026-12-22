import {
    BookOpen,
    Briefcase,
    Car,
    Clapperboard,
    Coffee,
    Coins,
    CreditCard,
    Dumbbell,
    Gift,
    GraduationCap,
    HeartPulse,
    House,
    Laptop,
    PawPrint,
    PiggyBank,
    Plane,
    ShoppingBag,
    ShoppingCart,
    Smartphone,
    Tag,
    TrendingUp,
    Utensils,
    Wrench,
    Zap,
} from '@lucide/vue';
import type { Component } from 'vue';

/** Icons a category can use. The keys are stored in the database. */
export const CATEGORY_ICONS: Record<string, Component> = {
    tag: Tag,
    house: House,
    'shopping-cart': ShoppingCart,
    'shopping-bag': ShoppingBag,
    utensils: Utensils,
    coffee: Coffee,
    car: Car,
    plane: Plane,
    zap: Zap,
    smartphone: Smartphone,
    wrench: Wrench,
    'heart-pulse': HeartPulse,
    dumbbell: Dumbbell,
    clapperboard: Clapperboard,
    'book-open': BookOpen,
    'graduation-cap': GraduationCap,
    'paw-print': PawPrint,
    gift: Gift,
    'credit-card': CreditCard,
    briefcase: Briefcase,
    laptop: Laptop,
    coins: Coins,
    'piggy-bank': PiggyBank,
    'trending-up': TrendingUp,
};

export const categoryIcon = (name: string | undefined): Component => (name && CATEGORY_ICONS[name]) || Tag;

/** Suggested colors that stay distinguishable from each other in charts. */
export const CATEGORY_COLORS = [
    '#257de0',
    '#f47230',
    '#00b894',
    '#f2a600',
    '#ee7fac',
    '#008a17',
    '#6a4ce2',
    '#ec4647',
];
