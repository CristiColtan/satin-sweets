export default {
    // categoriile fără buchete publicate nu apar în magazin
    visibleCategories: (state) =>
        state.bouquetCategories.filter((c) => c.products_count > 0),
    favoritesCount: (state) => state.favorites.ids.length,
    cartCount: (state) => {
        return state.cart.items.reduce((sum, item) => sum + item.quantity, 0)
    },
    cartTotal: (state) => {
        const total = state.cart.items
            .filter((item) => !item.unavailable)
            .reduce(
                (sum, item) =>
                    sum + item.quantity * Number(item.unit_price || 0),
                0,
            )

        return Math.round(total * 100) / 100
    },
}
