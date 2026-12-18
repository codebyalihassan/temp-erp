function getPercentagePrice(amount, percent) {
    return amount + (amount * (percent / 100))
}


function getPercentageOfPrice(amount) {

    const filtered = getAllPremiumPercentage().filter((item) => amount <= item.to && amount >= item.from)
    console.log("getAllPremiumPercentage", getAllPremiumPercentage())
    return filtered?.[0]?.percentage
}


function getAllPremiumPercentage() {
    const data = [];
    let percentage = 90;
    const params = new URLSearchParams(window.location.search);
    const minimumPercentage = 40 // Minimum Percentage

    // Check if 'asad' parameter is equal to '1'
    if (params.get('percentageadd')) {
        const percentageAdd = parseInt(params.get('percentageadd'), 10); // Parse the percentage add value
        percentage += percentageAdd; // Adjust the percentage
    }
    let value = 0;
    while (value < 3000) {
        const from = value;
        value += 75;
        const to = value;
        data.push({
            from: from,
            to: to,
            percentage: Math.max(percentage, minimumPercentage)
        });
        percentage--;
    }

    while (value < 9990) {
        const from = value;
        value += 233;
        const to = value;
        data.push({
            from: from,
            to: to,
            percentage: Math.max(percentage, minimumPercentage)
        });
        percentage--;
    }

    data.push({
        from: 9990,
        to: 10000000,
        percentage: Math.max(percentage, minimumPercentage)
    });
    console.log("getAllPremiumPercentage", data);

    return data;
}

function getComparisonAttributes(oldValue, newValue) {
    oldValue = (parseFloat(oldValue)).toFixed(3);
    newValue = (parseFloat(newValue)).toFixed(3);
    if (newValue > oldValue) {
        return {color: 'green', icon: '<i class="fa-solid fa-arrow-up"></i>'};
    } else if (newValue < oldValue) {
        return {color: 'red', icon: '<i class="fa-solid fa-arrow-down"></i>'};
    } else {
        return {color: 'yellow', icon: '='};
    }
}
