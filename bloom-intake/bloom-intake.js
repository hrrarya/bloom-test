(function () {
	var status      = document.getElementById( 'funding_status' );
	var fundingType = document.getElementById( 'bloom-funding-type-field' );

	if ( ! status || ! fundingType) {
		return;
	}

	function toggleFundingType() {
		fundingType.style.display = 'Approved' === status.value ? '' : 'none';
	}

	status.addEventListener( 'change', toggleFundingType );
	toggleFundingType();
})();
