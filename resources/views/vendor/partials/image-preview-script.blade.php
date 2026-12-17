{{-- VENDOR ADD SURPLUS: to see preview of edit uploaded image & add multiple listings --}}

<script>
    
    // these variables are from create-food-listing.blade "<div id=#>", "<template id=#>" & "<button id=#>"
    const foodListingForms = document.querySelector('#food-listing-forms');
    const foodListingTemplate = document.querySelector('#food-listing-template');
    const addMoreListingsButton = document.querySelector('#add-more-listings');
    let nextListingIndex = 0;

    // foodListingForms.children.length is to determine the next form for new listings, so that the form fields have unique names and ID
    if (foodListingForms) {
        nextListingIndex = foodListingForms.children.length;
    }

    // function to show image preview when user selects an image file for a food listing
    function showImagePreview(imageInput) {
        const imagePreview = imageInput.closest('.vendor-image-field').querySelector('.vendor-image-preview');
        const selectedFile = imageInput.files[0];

        if (selectedFile) {
            imagePreview.src = URL.createObjectURL(selectedFile);
            imagePreview.hidden = false;
        }
    }

    // modify css class of image preview when user selects an image file for a food listing
    if (foodListingForms) {
        foodListingForms.addEventListener('change', function (event) {
            if (event.target.classList.contains('vendor-image-input')) {
                showImagePreview(event.target);
            }
        });

        foodListingForms.addEventListener('click', function (event) {
            if (event.target.classList.contains('vendor-remove-listing-button')) {
                event.target.closest('.vendor-listing-form-card').remove();
            }
        });
    }

    // add more listings button: when clicked, clone the hidden template and append it to the form
    if (addMoreListingsButton && foodListingForms && foodListingTemplate) {
        addMoreListingsButton.addEventListener('click', function () {
            const listingIndex = nextListingIndex;
            const listingNumber = listingIndex + 1;
            let newListingHtml = foodListingTemplate.innerHTML;

            newListingHtml = newListingHtml.replaceAll('LISTING_INDEX', listingIndex);
            newListingHtml = newListingHtml.replaceAll('LISTING_NUMBER', listingNumber);

            foodListingForms.insertAdjacentHTML('beforeend', newListingHtml);
            nextListingIndex = nextListingIndex + 1;
        });
    }
</script>
