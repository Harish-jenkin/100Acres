<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\District;
use App\Models\Locality;
use App\Models\Pincode;
use App\Models\State;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * All-India location import: States/UTs → Districts (~750) from the bundled
 * dataset, plus representative localities for major districts so search and
 * the wizard have sensible defaults everywhere. Telangana's Warangal &
 * Hanamkonda localities are preserved and attached to their districts.
 */
class IndiaLocationSeeder extends Seeder
{
    /** Popular localities per major district (representative, extendable via admin). */
    private array $cityLocalities = [
        'Warangal' => ['Kazipet', 'Subedari', "Doctor's Colony", 'Madikonda', 'Naim Nagar', 'Kothapet', 'Budharaopet', 'Vidyanagar', 'Rampur', 'Arepally'],
        'Hanamkonda' => ['Hanamkonda Chowrasta', 'JP Nagar', 'Kakaji Nagar', 'Lashkar Guda', 'Narsampet Road', 'Bhupasamudram', 'Chintalpally', 'Fastand Nagar'],
        'Warangal (Urban)' => ['Kazipet', 'Subedari', 'Madikonda', 'Naim Nagar', 'Kothapet', 'Budharaopet', 'Vidyanagar', 'Rampur', 'Arepally'],
        'Warangal (Rural)' => ["Doctor's Colony", 'Narsampet', 'Wardhannapet', 'Bhupalpally Road', 'Parkal'],
        'Hanumakonda' => ['Hanamkonda Chowrasta', 'JP Nagar', 'Kakaji Nagar', 'Lashkar Guda', 'Narsampet Road', 'Bhupasamudram', 'Chintalpally', 'Fastand Nagar'],
        'Hyderabad' => ['Gachibowli', 'Kukatpally', 'Madhapur', 'Banjara Hills', 'Jubilee Hills', 'Ameerpet', 'Begumpet', 'Secunderabad', 'Kondapur', 'Miyapur', 'LB Nagar', 'Uppal', 'Himayatnagar', 'Bachupally', 'Nizampet'],
        'Mumbai (Suburban)' => ['Andheri West', 'Andheri East', 'Bandra West', 'Goregaon', 'Malad', 'Borivali', 'Powai', 'Chembur', 'Khar'],
        'Pune' => ['Kothrud', 'Baner', 'Wakad', 'Hinjewadi', 'Viman Nagar', 'Kharadi', 'Magarpatta', 'Hadapsar', 'Pimpri-Chinchwad'],
        'Bengaluru' => ['Whitefield', 'Koramangala', 'Indiranagar', 'HSR Layout', 'Jayanagar', 'Electronic City', 'Hebbal', 'Marathahalli', 'Sarjapur Road', 'Yelahanka'],
        'Bengaluru (Bangalore) Urban' => ['Whitefield', 'Koramangala', 'Indiranagar', 'HSR Layout', 'Jayanagar', 'Electronic City', 'Hebbal', 'Marathahalli', 'Sarjapur Road', 'Yelahanka'],
        'Bengaluru (Bangalore) Rural' => ['Devanahalli', 'Nelamangala', 'Doddaballapur', 'Hoskote'],
        'Mumbai Suburban' => ['Andheri West', 'Andheri East', 'Bandra West', 'Goregaon', 'Malad', 'Borivali', 'Powai', 'Chembur', 'Khar'],
        'Mumbai City' => ['Colaba', 'Marine Lines', 'Dadar', 'Worli', 'Tardeo'],
        'Pune' => ['Kothrud', 'Baner', 'Wakad', 'Hinjewadi', 'Viman Nagar', 'Kharadi', 'Magarpatta', 'Hadapsar', 'Pimpri-Chinchwad'],
        'Chennai' => ['Adyar', 'Anna Nagar', 'Velachery', 'T Nagar', 'OMR / Sholinganallur', 'Porur', 'Mylapore', 'Perungudi'],
        'Delhi' => ['Dwarka', 'Rohini', 'Saket', 'Vasant Kunj', 'Karol Bagh', 'Lajpat Nagar', 'Pitampura', 'Mayur Vihar'],
        'Gurugram' => ['DLF Phase 1', 'DLF Phase 2', 'Sohna Road', 'Golf Course Road', 'Sector 56', 'Sector 49', 'Manesar'],
        'Noida' => ['Sector 62', 'Sector 78', 'Sector 137', 'Greater Noida West', 'Sector 150', 'Sector 44'],
        'Ahmedabad' => ['Satellite', 'Bopal', 'SG Highway', 'Maninagar', 'Chandkheda', 'Thaltej', 'Vastrapur'],
        'Kolkata' => ['Salt Lake', 'New Town', 'Behala', 'Howrah', 'Garia', 'Jadavpur', 'Dumdum'],
        'Jaipur' => ['Vaishali Nagar', 'Mansarovar', 'Malviya Nagar', 'Jagatpura', 'Ajmer Road', 'Tonk Road'],
        'Lucknow' => ['Gomti Nagar', 'Hazratganj', 'Alambagh', 'Indira Nagar', 'Vibhuti Khand'],
        'Indore' => ['Vijay Nagar', 'Bicholi Mardana', 'Saket Nagar', 'Rau', 'Bengali Square'],
        'Nagpur' => ['Dharampeth', 'Wardha Road', 'Manish Nagar', 'Besa', 'Sitabuldi'],
        'Surat' => ['Adajan', 'Vesu', 'Palanpur Patiya', 'Dumas Road', 'Katargam'],
        'Bhopal' => ['Kolar Road', 'Hoshangabad Road', 'Arera Colony', 'Bairagarh', 'Katara Hills'],
        'Patna' => ['Boring Road', 'Kankarbagh', 'Bailey Road', 'Danapur', 'Rajendra Nagar'],
        'Kochi' => ['Kakkanad', 'Aluva', 'Edappally', 'Marine Drive', 'Vyttila'],
        'Visakhapatnam' => ['MVP Colony', 'Madhurawada', 'Gajuwaka', 'Rushikonda', 'Seethammadhara'],
        'Coimbatore' => ['RS Puram', 'Saravanampatti', 'Peelamedu', 'Vadavalli', 'Gandhipuram'],
        'Chandigarh' => ['Sector 34', 'Sector 43', 'Sector 22', 'Manimajra', 'Zirakpur'],
        'Thiruvananthapuram' => ['Kazhakootam', 'Sreekariyam', 'Pattom', 'Karamana', 'Vazhuthacaud'],
        'Bhubaneswar' => ['Patia', 'Khandagiri', 'Saheed Nagar', 'Jaydev Vihar', 'Chandrasekharpur'],
        'Guwahati' => ['Khanapara', 'Six Mile', 'GS Road', 'Zoo Road', 'Paltan Bazar'],
        'Dehradun' => ['Rajpur Road', 'Sahastradhara Road', 'Clement Town', 'Mussoorie Road'],
        'Raipur' => ['Shankar Nagar', 'Devendra Nagar', 'Amlidih', 'VIP Road'],
        'Bilaspur' => ['Bilaspur Town', 'Korba Road', 'Sirgitti', 'Ratanpur'],
        'Bilaspur' => ['Bilaspur Town', 'Korba Road', 'Sirgitti', 'Ratanpur', 'Ghuggis', 'Jamthi'],
        'Ranchi' => ['Lalpur', 'Doranda', 'Hinoo', 'Bariatu', 'Ratu Road'],
        'Ludhiana' => ['Model Town', 'Sarabha Nagar', 'Ferozepur Road', 'Civil City'],
        'Nashik' => ['College Road', 'Gangapur Road', 'Panchavati', 'Indira Nagar'],
        'Vijayawada' => ['Benz Circle', 'Gunadala', 'Bhavanipuram', 'Patamata', 'Gollapudi'],
        'Mysuru' => ['Vijayanagar', 'Kuvempunagar', 'JP Nagar', 'Hebbal Industrial Area'],
        'Tiruchirappalli' => ['Thillai Nagar', 'Srirangam', 'Cantonment', 'Woraiyur'],
        'Panaji' => ['Panaji', 'Porvorim', 'Miramar', 'Dona Paula', 'Mapusa'],
        'North Goa' => ['Calangute', 'Anjuna', 'Mapusa', 'Panaji'],
        'South Goa' => ['Margao', 'Vasco da Gama', 'Colva', 'Dabolim'],
        'Srinagar' => ['Lal Chowk', 'Rajbagh', 'Bemina', 'Hyderpora'],
        'Imphal West' => ['Kwakeithel', 'Singjamei', 'Lamphel', 'Paona Bazar'],
        'East Khasi Hills' => ['Laitumkhrah', 'Police Bazar', 'Nongthymmai', 'Mawlai'],
        'Aizawl' => ['Chanmari', 'Zarkawt', 'Bawngkawn', 'Dawrpui'],
        'Kohima' => ['Kohima Town', 'P.R. Hill', 'Kitsubozou', 'Upper Chandmari'],
        'West Tripura' => ['Agartala Town', 'Krishnanagar', 'Kunjaban', 'Melarmath'],
        'Gangtok District' => ['MG Marg', 'Tadong', 'Ranke', 'Deorali'],
        'Papum Pare' => ['Naharlagun', 'Nirjuli', 'Banderdewa', 'Itanagar'],
        'Puducherry' => ['White Town', 'Muthialpet', 'Lawspet', 'Villianur'],
        'South Andaman' => ['Aberdeen Bazar', 'Junglighat', 'Haddo', 'Lamba Line'],
        'Dadra & Nagar Haveli' => ['Silvassa Town', 'Dapada', 'Amli', 'Naroli'],
        'Daman' => ['Daman Town', 'Moti Daman', 'Nani Daman', 'Devka'],
    ];

    public function run(): void
    {
        $datasetPath = storage_path('india_states_districts.json');
        abort_unless(file_exists($datasetPath), 500, 'Location dataset missing: storage/india_states_districts.json');

        $data = json_decode(file_get_contents($datasetPath), true);
        abort_unless(is_array($data), 500, 'Invalid location dataset.');

        $localityMap = collect($this->cityLocalities)
            ->mapWithKeys(fn ($list, $district) => [Str::slug($district) => $list]);

        foreach ($data['states'] as $stateData) {
            $state = State::create([
                'name' => $stateData['state'],
                'slug' => Str::slug($stateData['state']),
            ]);

            foreach ($stateData['districts'] as $districtData) {
                $dName = $districtData['name'];
                $dSlug = Str::slug($dName);

                // Disambiguate duplicate district names across states (e.g. Bilaspur in HP & CG):
                // append state slug on collision.
                $citySlug = City::where('slug', $dSlug)->exists()
                    ? $dSlug . '-' . Str::slug($stateData['state'])
                    : $dSlug;

                $district = District::create([
                    'state_id' => $state->id,
                    'name' => $dName,
                    'slug' => $citySlug,
                ]);

                // Maintain a city record too (SEO URLs + legacy UI use city slugs)
                $city = City::create([
                    'state_id' => $state->id,
                    'name' => $dName,
                    'slug' => $citySlug,
                ]);

                // Representative localities
                $localities = $localityMap->get($dSlug, []);
                $sort = 0;
                foreach ($localities as $locName) {
                    $locName = trim($locName);
                    if ($locName === '') {
                        continue;
                    }
                    $loc = Locality::create([
                        'city_id' => $city->id,
                        'district_id' => $district->id,
                        'name' => $locName,
                        'slug' => Str::slug($locName),
                        'sort_order' => ++$sort,
                    ]);
                    Pincode::create(['locality_id' => $loc->id, 'pincode' => '500000']); // editable placeholder
                }

                // Always give the district one "Central" locality so it's usable out of the box
                if (! in_array('Central', $localities, true)) {
                    $loc = Locality::create([
                        'city_id' => $city->id,
                        'district_id' => $district->id,
                        'name' => 'Central ' . $dName,
                        'slug' => 'central-' . $dSlug,
                        'sort_order' => ++$sort,
                    ]);
                    Pincode::create(['locality_id' => $loc->id, 'pincode' => '500000']);
                }
            }
        }
    }
}
