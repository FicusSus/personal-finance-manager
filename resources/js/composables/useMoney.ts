import { useAuthStore } from '@/stores/auth';
import { formatMoney, formatMoneyCompact } from '@/utils/money';

/** Money formatting in the currency of the signed-in user. */
export function useMoney() {
    const auth = useAuthStore();

    return {
        money: (cents: number) => formatMoney(cents, auth.currency),
        moneyCompact: (cents: number) => formatMoneyCompact(cents, auth.currency),
    };
}
