(() => {
  const associationSelect = document.getElementById("id_association");
  const productSelect = document.getElementById("produit");
  const searchButton = document.getElementById("show-matching-associations");
  const results = document.getElementById("matching-associations");
  const recipientData = document.getElementById("donation-recipient-data");

  if (!associationSelect || !productSelect) {
    return;
  }

  if (searchButton && results && recipientData) {
    const data = JSON.parse(recipientData.textContent || "{}");
    const productsByAssociation = data.productsByAssociation || {};
    const needs = Array.isArray(data.needs) ? data.needs : [];
    const associationDetails = new Map();

    needs.forEach((need) => {
      associationDetails.set(String(need.association_id), {
        name: need.association_nom,
        city: need.association_ville,
        capacity: Number(need.capacite_mensuelle_kg),
      });
    });

    function updateAssociationOptions(clearSelection) {
      const previousAssociation = clearSelection ? "0" : associationSelect.value || "0";
      const product = productSelect.value;
      const associationIds = Object.keys(productsByAssociation)
        .filter((associationId) => !product || productsByAssociation[associationId].includes(product))
        .sort((left, right) => {
          const leftName = associationDetails.get(left)?.name || "";
          const rightName = associationDetails.get(right)?.name || "";
          return leftName.localeCompare(rightName, "fr");
        });

      associationSelect.replaceChildren(
        new Option("Repartition automatique selon les besoins", "0")
      );
      associationIds.forEach((associationId) => {
        const details = associationDetails.get(associationId);
        if (!details) {
          return;
        }
        const option = new Option(
          `${details.name} · ${details.city}${details.capacity > 0 ? "" : " — capacite a configurer"}`,
          associationId
        );
        option.disabled = details.capacity <= 0;
        associationSelect.add(option);
      });

      const selectableIds = associationIds.filter(
        (associationId) => (associationDetails.get(associationId)?.capacity || 0) > 0
      );
      associationSelect.value = selectableIds.includes(previousAssociation)
        ? previousAssociation
        : "0";
    }

    function renderMatchingAssociations() {
      const product = productSelect.value;
      results.replaceChildren();

      if (!product) {
        const message = document.createElement("p");
        message.textContent = "Choisissez d'abord le produit que vous souhaitez donner.";
        results.append(message);
        return;
      }

      const matches = needs
        .filter((need) => need.produit.toLocaleLowerCase("fr") === product.toLocaleLowerCase("fr"))
        .sort((left, right) => left.association_nom.localeCompare(right.association_nom, "fr"));

      if (matches.length === 0) {
        const message = document.createElement("p");
        message.textContent = "Aucune association active ne demande actuellement ce produit.";
        results.append(message);
        return;
      }

      const heading = document.createElement("p");
      heading.className = "recipient-results-heading";
      heading.textContent = `${matches.length} association${matches.length > 1 ? "s" : ""} demande${matches.length > 1 ? "nt" : ""} ce produit`;
      results.append(heading);

      matches.forEach((need) => {
        const card = document.createElement("article");
        card.className = "recipient-card";

        const details = document.createElement("div");
        const name = document.createElement("strong");
        name.textContent = need.association_nom;
        const city = document.createElement("small");
        city.textContent = need.association_ville;
        const amount = document.createElement("p");
        amount.textContent = `${Number(need.quantite_restante_kg).toLocaleString("fr-FR", {
          maximumFractionDigits: 1,
        })} kg encore recherches`;
        details.append(name, city, amount);

        const chooseButton = document.createElement("button");
        chooseButton.type = "button";
        chooseButton.className = "button secondary";
        chooseButton.disabled = Number(need.capacite_mensuelle_kg) <= 0;
        chooseButton.textContent = chooseButton.disabled ? "Capacite requise" : "Choisir";
        if (chooseButton.disabled) {
          const capacityMessage = document.createElement("small");
          capacityMessage.className = "recipient-capacity-warning";
          capacityMessage.textContent = "L'association doit configurer sa capacite mensuelle avant de recevoir un don.";
          details.append(capacityMessage);
        }
        chooseButton.addEventListener("click", () => {
          associationSelect.value = String(need.association_id);
          results.hidden = true;
          searchButton.setAttribute("aria-expanded", "false");
          associationSelect.focus();
        });

        card.append(details, chooseButton);
        results.append(card);
      });
    }

    productSelect.addEventListener("change", () => {
      updateAssociationOptions(true);
      results.hidden = true;
      searchButton.setAttribute("aria-expanded", "false");
    });

    searchButton.addEventListener("click", () => {
      const shouldShow = results.hidden;
      if (shouldShow) {
        renderMatchingAssociations();
      }
      results.hidden = !shouldShow;
      searchButton.setAttribute("aria-expanded", String(shouldShow));
    });

    updateAssociationOptions(false);
    return;
  }

  const productsData = document.getElementById("produits-par-association");
  if (!productsData) {
    return;
  }

  const productsByAssociation = JSON.parse(productsData.textContent || "{}");
  const allProducts = Object.values(productsByAssociation).reduce(
    (products, associationProducts) => products.concat(associationProducts),
    []
  );

  function updateProducts(clearSelection) {
    const associationId = associationSelect.value;
    const availableProducts =
      associationId === "0"
        ? Array.from(new Set(allProducts))
        : productsByAssociation[associationId] || [];
    const currentProduct = clearSelection ? "" : productSelect.value;

    productSelect.replaceChildren(new Option("Choisir un produit demande...", ""));
    availableProducts.forEach((product) => {
      productSelect.add(new Option(product, product));
    });

    if (currentProduct && !availableProducts.includes(currentProduct)) {
      productSelect.add(
        new Option(`${currentProduct} — a revalider`, currentProduct, true, true)
      );
    } else if (currentProduct) {
      productSelect.value = currentProduct;
    }
  }

  associationSelect.addEventListener("change", () => updateProducts(true));
  updateProducts(false);
})();
