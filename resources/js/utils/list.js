// Geser item dalam array (delta -1 = naik, +1 = turun).
export function moveItem(list, from, delta) {
    const to = from + delta;

    if (to < 0 || to >= list.length) {
        return;
    }

    const [item] = list.splice(from, 1);
    list.splice(to, 0, item);
}
