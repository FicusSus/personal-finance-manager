import { ref } from 'vue';

// The inline script in app.blade.php has already applied the saved theme.
const isDark = ref(document.documentElement.classList.contains('dark'));

export function useTheme() {
    function toggle(): void {
        isDark.value = !isDark.value;
        document.documentElement.classList.toggle('dark', isDark.value);
        localStorage.setItem('theme', isDark.value ? 'dark' : 'light');
    }

    return { isDark, toggle };
}
