(function () {
	var form        = document.getElementById( 'bloom-intake-form' );
	var message     = document.getElementById( 'bloom-form-message' );
	var status      = document.getElementById( 'funding_status' );
	var fundingType = document.getElementById( 'bloom-funding-type-field' );

	function toggleFundingType() {
		if ( ! status || ! fundingType) {
			return;
		}
		fundingType.style.display = 'Approved' === status.value ? '' : 'none';
	}

	function showMessage( text, type ) {
		if ( ! message) {
			return;
		}
		message.textContent = text;
		message.className   = 'bloom-message bloom-message--' + type;
	}

	function submitForm( event ) {
		event.preventDefault();

		var data = new FormData( form );
		data.delete( 'bloom_submit' );
		data.append( 'action', 'bloom_intake_submit' );

		var button = form.querySelector( 'input[type=submit]' );
		if ( button) {
			button.disabled = true;
		}

		fetch(
			window.bloomIntake.ajaxUrl,
			{
				method: 'POST',
				body: data,
				credentials: 'same-origin'
			}
		)
			.then(
				function ( response ) {
					return response.json();
				}
			)
			.then(
				function ( result ) {
					if ( result && result.success) {
							showMessage( result.data.message, 'success' );
							form.reset();
							toggleFundingType();
					} else {
						showMessage( ( result && result.data && result.data.message ) || window.bloomIntake.errorMessage, 'error' );
					}
				}
			)
			.catch(
				function () {
					showMessage( window.bloomIntake.errorMessage, 'error' );
				}
			)
			.finally(
				function () {
					if ( button) {
							button.disabled = false;
					}
				}
			);
	}

	if ( form) {
		form.addEventListener( 'submit', submitForm );
	}

	if ( status) {
		status.addEventListener( 'change', toggleFundingType );
		toggleFundingType();
	}
})();
