document.addEventListener('DOMContentLoaded', () => {
    const quantityInput = document.getElementById('quantity-input');
    const addItemBtn = document.getElementById('add-item-btn');
    const orderItemsContainer = document.getElementById('order-items-container');
    const orderForm = document.getElementById('order-form');
    const formMessage = document.getElementById('form-message');
    const totalPriceDisplay = document.getElementById('total-price-display');

    let orderItems = [];
    let itemIdCounter = 0;

    const formatCurrency = (amount) => {
        return new Intl.NumberFormat('cs-CZ', { style: 'currency', currency: 'CZK' }).format(amount);
    };

    const renderOrderItems = () => {
        let grandTotal = 0;

        if (orderItems.length === 0) {
            orderItemsContainer.innerHTML = '<p>Zatím nebyly přidány žádné položky.</p>';
            totalPriceDisplay.textContent = formatCurrency(0);
            return;
        }

        orderItemsContainer.innerHTML = '';
        orderItems.forEach(item => {
            const lineTotal = item.unitPrice * item.quantity;
            grandTotal += lineTotal;

            const itemDiv = document.createElement('div');
            itemDiv.classList.add('order-item');
            itemDiv.dataset.itemId = item.id;
            itemDiv.innerHTML = `
                <span><strong>${item.productName}</strong></span>
                <span>${item.quantity} ks × ${formatCurrency(item.unitPrice)}</span>
                <span style="font-weight: bold;">${formatCurrency(lineTotal)}</span>
                <button type="button" class="remove-item-btn" title="Odebrat položku">×</button>
            `;
            orderItemsContainer.appendChild(itemDiv);
        });

        totalPriceDisplay.textContent = formatCurrency(grandTotal);
    };

    addItemBtn.addEventListener('click', () => {
        const quantity = parseInt(quantityInput.value, 10);

        if (isNaN(quantity) || quantity < 1 || quantity > 10) {
            alert('Množství musí být celé číslo v rozmezí od 1 do 10.');
            return;
        }

        // Jediný produkt: pokud už existuje, navýšíme množství (praktické chování).
        const existingItem = orderItems.find(item => item.productId === PRODUCT_CONFIG.productId);
        if (existingItem) {
            const newQty = existingItem.quantity + quantity;
            if (newQty > 10) {
                alert('Maximální množství v objednávce je 10 ks.');
                return;
            }
            existingItem.quantity = newQty;
        } else {
            orderItems.push({
                id: itemIdCounter++,
                productId: PRODUCT_CONFIG.productId,
                productName: PRODUCT_CONFIG.productName,
                quantity,
                unitPrice: Number(PRODUCT_CONFIG.unitPrice)
            });
        }

        renderOrderItems();
    });

    orderItemsContainer.addEventListener('click', (e) => {
        if (e.target.classList.contains('remove-item-btn')) {
            const itemIdToRemove = parseInt(e.target.closest('.order-item').dataset.itemId, 10);
            orderItems = orderItems.filter(item => item.id !== itemIdToRemove);
            renderOrderItems();
        }
    });

    orderForm.addEventListener('submit', async (e) => {
        e.preventDefault();

        formMessage.textContent = '';
        const fullName = document.getElementById('full-name').value;
        const email = document.getElementById('email').value;
        const orderNotes = document.getElementById('order-notes').value;

        if (orderItems.length === 0) {
            formMessage.textContent = 'Do objednávky přidej alespoň jednu položku.';
            formMessage.className = 'error';
            return;
        }

        const orderData = {
            fullName,
            email,
            items: orderItems,
            notes: orderNotes
        };

        try {
            const response = await fetch('send_order.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(orderData)
            });

            const result = await response.json();

            if (result.success) {
                formMessage.textContent = 'Objednávka byla úspěšně odeslána! Co nevidět se ozvu.';
                formMessage.className = 'success';

                orderForm.reset();
                document.getElementById('order-notes').value = '';
                orderItems = [];
                renderOrderItems();
                quantityInput.value = 1;
            } else {
                throw new Error(result.message || 'Došlo k chybě při odesílání. Zkus to prosím později nebo mě kontaktuj na čísle 777 367 942.');
            }
        } catch (error) {
            formMessage.textContent = `Chyba: ${error.message}`;
            formMessage.className = 'error';
        }
    });

    renderOrderItems();
});

