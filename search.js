document.querySelectorAll("table").forEach(table => {
    // Make a search box and put it above the table
    const box = document.createElement("input");
    box.type = "search";
    box.placeholder = "Search...";
    table.before(box);

    box.addEventListener("input", () => {
        const word = box.value.toLowerCase();

        table.querySelectorAll("tr").forEach((row, i) => {
            if (i === 0) return;   // always keep the headings

            const text = [...row.cells].map(cell => {
                // Use the chosen value if the cell has a dropdown or date box
                const field = cell.querySelector("select, input:not([type=hidden])");
                return field ? field.value : cell.textContent;
            }).join(" ").toLowerCase();

            row.style.display = text.includes(word) ? "" : "none";
        });
    });
});