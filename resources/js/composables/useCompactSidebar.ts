import { onBeforeUnmount, onMounted } from 'vue';
import { useSidebar } from '@/components/ui/sidebar';

/*
   На странице презентации слайдам нужно место: левое меню на время
   сворачиваем до иконок, а уходя — разворачиваем обратно.

   Меняем состояние напрямую, а не через setOpen: тот запоминает его
   в cookie, и меню осталось бы свёрнутым на всех страницах. Развернул
   человек меню сам, пока был здесь, — его выбор не трогаем.
*/
export function useCompactSidebar(): void {
    const { open, isMobile } = useSidebar();
    let collapsedByUs = false;

    onMounted(() => {
        if (!isMobile.value && open.value) {
            open.value = false;
            collapsedByUs = true;
        }
    });

    onBeforeUnmount(() => {
        if (collapsedByUs && !open.value) open.value = true;
    });
}
